<?php
// models/License.php
require_once BASE_PATH . '/core/Model.php';

class License extends Model {
    protected $table = 'licenseAgreements';
    
    // FR-D01: Royalty Calculation Engine
    public function calculateRoyalty($agreementId, $salesData) {
        $agreement = $this->find($agreementId);
        if (!$agreement) {
            throw new Exception("License agreement not found");
        }
        
        $calculatedRoyalties = [];
        
        foreach ($salesData as $sale) {
            $royalty = 0;
            switch ($agreement['licenseType']) {
                case 'exclusive':
                case 'non_exclusive':
                case 'sole':
                    if ($agreement['royaltyBasis'] === 'net_sales') {
                        $royalty = $sale['amount'] * ($agreement['royaltyRate'] / 100);
                    } elseif ($agreement['royaltyBasis'] === 'per_unit') {
                        $royalty = $sale['units'] * $agreement['royaltyRate'];
                    }
                    break;
            }
            
            $calculatedRoyalties[] = [
                'sale_id' => $sale['id'],
                'amount' => $sale['amount'],
                'royalty' => round($royalty, 4) // 4 decimal places as per constraints
            ];
        }
        
        return $calculatedRoyalties;
    }
    
    // FR-D02: License Termination Logic
    public function checkTerminationConditions($agreementId) {
        $agreement = $this->find($agreementId);
        $terminationFlags = [];
        
        // Check expiration
        if (new DateTime($agreement['expirationDate']) <= new DateTime()) {
            $terminationFlags[] = 'expired';
        }
        
        // Check if within 90 days of expiration
        $daysUntilExpiration = (new DateTime($agreement['expirationDate']))->diff(new DateTime())->days;
        if ($daysUntilExpiration <= 90 && $agreement['status'] === 'active') {
            $terminationFlags[] = 'approaching_expiration';
        }
        
        // Check for payment breaches
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as missed_payments 
            FROM paymentRecords 
            WHERE agreementID = ? AND paymentDate > DATE_ADD(CURDATE(), INTERVAL 90 DAY)
        ");
        $stmt->execute([$agreementId]);
        $result = $stmt->fetch();
        
        if ($result['missed_payments'] > 0) {
            $terminationFlags[] = 'payment_breach';
        }
        
        return $terminationFlags;
    }
    
    // FR-D03: Sublicensing Permission Checker
    public function canSublicense($agreementId) {
        $stmt = $this->db->prepare("
            SELECT allowsSublicensing FROM licenseAgreements WHERE agreementID = ?
        ");
        $stmt->execute([$agreementId]);
        $result = $stmt->fetch();
        
        return $result && $result['allowsSublicensing'] == 1;
    }
    
    // FR-D04: Exclusive vs Non-Exclusive Conflict Checker
    public function checkLicenseConflicts($patentId, $territory, $licenseType) {
        $stmt = $this->db->prepare("
            SELECT * FROM licenseAgreements 
            WHERE patentID = ? 
            AND status = 'active'
            AND (
                (licenseType = 'exclusive' AND ? IN ('exclusive', 'non_exclusive'))
                OR (licenseType = 'non_exclusive' AND ? = 'exclusive')
            )
            AND (territory = ? OR territory = 'worldwide' OR ? = 'worldwide')
        ");
        $stmt->execute([$patentId, $licenseType, $licenseType, $territory, $territory]);
        
        return $stmt->fetchAll();
    }
    
    // FR-D05: Territorial Rights Manager
    public function getTerritorialRights($patentId) {
        $stmt = $this->db->prepare("
            SELECT * FROM licenseAgreements 
            WHERE patentID = ? AND status = 'active'
            ORDER BY territory
        ");
        $stmt->execute([$patentId]);
        return $stmt->fetchAll();
    }
    
    public function validateTerritory($agreementId, $country) {
        $agreement = $this->find($agreementId);
        if (!$agreement) return false;
        
        $territories = explode(',', $agreement['territory']);
        return in_array($country, $territories) || in_array('worldwide', $territories);
    }
    
    // FR-D06: Minimum Sales Quota Monitor
    public function checkSalesQuota($agreementId, $period = 'quarterly') {
        $agreement = $this->find($agreementId);
        if (!$agreement['minimumRoyalty']) {
            return ['met' => true, 'message' => 'No minimum quota set'];
        }
        
        $dateRange = $this->getDateRangeForPeriod($period);
        
        $stmt = $this->db->prepare("
            SELECT SUM(amount) as total_sales 
            FROM paymentRecords 
            WHERE agreementID = ? 
            AND paymentDate BETWEEN ? AND ?
        ");
        $stmt->execute([$agreementId, $dateRange['start'], $dateRange['end']]);
        $result = $stmt->fetch();
        
        $totalSales = $result['total_sales'] ?? 0;
        $met = $totalSales >= $agreement['minimumRoyalty'];
        
        return [
            'met' => $met,
            'total_sales' => $totalSales,
            'minimum_required' => $agreement['minimumRoyalty'],
            'shortfall' => $met ? 0 : $agreement['minimumRoyalty'] - $totalSales
        ];
    }
    
    // FR-D07: Revenue Distribution Logic
    public function distributeRevenue($agreementId, $paymentAmount, $paymentDate) {
        $agreement = $this->find($agreementId);
        
        // Get distribution rules
        $stmt = $this->db->prepare("
            SELECT * FROM revenueDistributionRules 
            WHERE agreementID = ? OR (patentID = ? AND isDefault = 1)
        ");
        $stmt->execute([$agreementId, $agreement['patentID']]);
        $rules = $stmt->fetchAll();
        
        $distributions = [];
        $remainingAmount = $paymentAmount;
        
        foreach ($rules as $rule) {
            $amount = 0;
            if ($rule['distributionType'] === 'percentage') {
                $amount = $paymentAmount * ($rule['percentage'] / 100);
            } elseif ($rule['distributionType'] === 'fixed') {
                $amount = min($rule['fixedAmount'], $remainingAmount);
            }
            
            $distributions[] = [
                'beneficiary_type' => $rule['beneficiaryType'],
                'beneficiary_id' => $rule['beneficiaryID'],
                'amount' => round($amount, 4),
                'payment_date' => $paymentDate
            ];
            
            $remainingAmount -= $amount;
        }
        
        // Record distributions
        foreach ($distributions as $dist) {
            $stmt = $this->db->prepare("
                INSERT INTO revenueDistributions (agreementID, beneficiaryType, beneficiaryID, amount, paymentDate)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$agreementId, $dist['beneficiary_type'], $dist['beneficiary_id'], $dist['amount'], $paymentDate]);
        }
        
        return $distributions;
    }
    
    private function getDateRangeForPeriod($period) {
        $now = new DateTime();
        switch ($period) {
            case 'monthly':
                return [
                    'start' => (clone $now)->modify('first day of this month')->format('Y-m-d'),
                    'end' => (clone $now)->modify('last day of this month')->format('Y-m-d')
                ];
            case 'quarterly':
                $quarter = ceil($now->format('n') / 3);
                $year = $now->format('Y');
                return [
                    'start' => date('Y-m-d', strtotime($year . '-' . (($quarter - 1) * 3 + 1) . '-01')),
                    'end' => date('Y-m-d', strtotime($year . '-' . ($quarter * 3) . '-01 +1 month -1 day'))
                ];
            case 'annually':
                return [
                    'start' => $now->format('Y') . '-01-01',
                    'end' => $now->format('Y') . '-12-31'
                ];
            default:
                return [
                    'start' => (clone $now)->modify('-90 days')->format('Y-m-d'),
                    'end' => $now->format('Y-m-d')
                ];  
        }
    }
    
    public function getPayments($agreementId) {
        $stmt = $this->db->prepare("
            SELECT * FROM paymentRecords WHERE agreementID = ? ORDER BY paymentDate DESC
        ");
        $stmt->execute([$agreementId]);
        return $stmt->fetchAll();
    }
    
    public function addPayment($agreementId, $amount, $paymentDate, $method, $transactionId) {
        $stmt = $this->db->prepare("
            INSERT INTO paymentRecords (agreementID, amount, paymentDate, paymentMethod, transactionID)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$agreementId, $amount, $paymentDate, $method, $transactionId]);
    }
}
?>