<?php
// models/Annuity.php
require_once BASE_PATH . '/core/Model.php';

class Annuity extends Model {
    protected $table = 'deadlines';
    
    // FR-C01: Recursive Renewal Deadline Calculator
    public function calculateAnnuityDeadlines($patentId, $grantDate, $jurisdiction) {
        $deadlines = [];
        $grantDateTime = new DateTime($grantDate);
        $currentYear = (int)$grantDateTime->format('Y');
        
        // FR-C03: Entity Size Discount Logic
        $stmt = $this->db->prepare("
            SELECT p.*, u.entitySize 
            FROM patentApplications p
            JOIN users u ON p.createdBy = u.userID
            WHERE p.patentID = ?
        ");
        $stmt->execute([$patentId]);
        $patent = $stmt->fetch();
        
        $discountFactor = 1;
        if ($patent && isset($patent['entitySize'])) {
            switch ($patent['entitySize']) {
                case 'small':
                    $discountFactor = 0.5;
                    break;
                case 'micro':
                    $discountFactor = 0.2;
                    break;
            }
        }
        
        switch ($jurisdiction) {
            case 'US':
                // US patent annuities (maintenance fees): 3.5, 7.5, 11.5 years
                $dueYears = [3.5, 7.5, 11.5];
                foreach ($dueYears as $years) {
                    $dueDate = (clone $grantDateTime)->modify("+{$years} years");
                    $deadlines[] = [
                        'due_date' => $dueDate->format('Y-m-d'),
                        'fee_amount' => $this->getUSMaintenanceFee($years, $discountFactor)
                    ];
                }
                break;
            case 'EPO':
                // EPO requires annual renewals from year 3
                for ($year = 3; $year <= 20; $year++) {
                    $dueDate = (clone $grantDateTime)->modify("+{$year} years")->modify('last day of month');
                    $deadlines[] = [
                        'due_date' => $dueDate->format('Y-m-d'),
                        'fee_amount' => $this->getEPORenewalFee($year, $discountFactor)
                    ];
                }
                break;
        }
        
        return $deadlines;
    }
    
    private function getUSMaintenanceFee($years, $discountFactor = 1) {
        $fees = [
            3.5 => 2000,
            7.5 => 3760,
            11.5 => 7700
        ];
        
        $baseFee = $fees[$years] ?? 0;
        return round($baseFee * $discountFactor, 2);
    }
    
    private function getEPORenewalFee($year, $discountFactor = 1) {
        $fees = [
            3 => 490, 4 => 610, 5 => 740, 6 => 870, 7 => 1000,
            8 => 1140, 9 => 1280, 10 => 1420, 11 => 1550, 12 => 1690,
            13 => 1830, 14 => 1970, 15 => 2110, 16 => 2250, 17 => 2390,
            18 => 2530, 19 => 2670, 20 => 2810
        ];
        
        $baseFee = $fees[$year] ?? 0;
        return round($baseFee * $discountFactor, 2);
    }
    
    public function createAnnuityDeadlines($patentId, $grantDate, $jurisdiction) {
        $deadlines = $this->calculateAnnuityDeadlines($patentId, $grantDate, $jurisdiction);
        
        foreach ($deadlines as $deadline) {
            $stmt = $this->db->prepare("
                INSERT INTO deadlines (patentID, deadlineType, dueDate, description, status)
                VALUES (?, 'annuity', ?, ?, 'pending')
            ");
            $stmt->execute([$patentId, $deadline['due_date'], "Annuity fee due for patent ID: {$patentId}"]);
        }
        
        return count($deadlines);
    }
    
    // FR-C02: Currency-Adjusted Fee Estimator
    public function convertCurrency($amount, $fromCurrency, $toCurrency) {
        // Simulated exchange rate API
        $exchangeRates = [
            'USD_TO_EUR' => 0.92,
            'EUR_TO_USD' => 1.09,
            'USD_TO_GBP' => 0.78,
            'GBP_TO_USD' => 1.28
        ];
        
        $key = "{$fromCurrency}_TO_{$toCurrency}";
        if (isset($exchangeRates[$key])) {
            return round($amount * $exchangeRates[$key], 2);
        }
        
        return $amount; // Return original if no conversion found
    }
    
    // FR-C04: Escalating Late Fee Protocol
    public function calculateLateFee($originalAmount, $daysLate) {
        if ($daysLate <= 0) return 0;
        
        // Escalating late fees
        if ($daysLate <= 30) {
            return $originalAmount * 0.10; // 10% surcharge
        } elseif ($daysLate <= 60) {
            return $originalAmount * 0.25; // 25% surcharge
        } elseif ($daysLate <= 90) {
            return $originalAmount * 0.50; // 50% surcharge
        } else {
            return $originalAmount; // 100% surcharge (double)
        }
    }
    
    // FR-C05: Automated Abandonment Warning
    public function getUpcomingDeadlines($daysThreshold = 90) {
        $stmt = $this->db->prepare("
            SELECT d.*, p.applicationNumber, p.title, u.email as assignee_email
            FROM deadlines d
            JOIN patentApplications p ON d.patentID = p.patentID
            LEFT JOIN users u ON d.assignedTo = u.userID
            WHERE d.dueDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            AND d.status = 'pending'
            ORDER BY d.dueDate ASC
        ");
        $stmt->execute([$daysThreshold]);
        return $stmt->fetchAll();
    }
    
    // FR-C06: Payment Reconciliation Hub
    public function recordPayment($patentId, $amount, $paymentDate, $transactionId, $paymentMethod) {
        $stmt = $this->db->prepare("
            INSERT INTO paymentRecords (patentID, amount, paymentDate, transactionID, paymentMethod)
            VALUES (?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([$patentId, $amount, $paymentDate, $transactionId, $paymentMethod]);
        
        // Mark associated deadlines as completed
        $stmt2 = $this->db->prepare("
            UPDATE deadlines 
            SET status = 'completed', completedDate = ?
            WHERE patentID = ? AND deadlineType = 'annuity' 
            AND dueDate <= ? AND status = 'pending'
        ");
        $stmt2->execute([$paymentDate, $patentId, $paymentDate]);
        
        return $result;
    }
    
    public function getPaymentHistory($patentId) {
        $stmt = $this->db->prepare("
            SELECT * FROM paymentRecords WHERE patentID = ? ORDER BY paymentDate DESC
        ");
        $stmt->execute([$patentId]);
        return $stmt->fetchAll();
    }
    
    // FR-C07: Patent Reinstatement Workflow
    public function initiateReinstatement($patentId, $reason, $userId) {
        $stmt = $this->db->prepare("
            INSERT INTO reinstatementRequests (patentID, reason, requestedBy, status, requestDate)
            VALUES (?, ?, ?, 'pending', NOW())
        ");
        $result = $stmt->execute([$patentId, $reason, $userId]);
        
        Database::getInstance()->logAudit(
            $userId, 'REQUEST_REINSTATEMENT', 'patent', $patentId, null, ['reason' => $reason]
        );
        
        return $result;
    }
    
    public function generateReinstatementPetition($patentId) {
        $stmt = $this->db->prepare("
            SELECT p.*, u.firstName, u.lastName, u.email
            FROM patentApplications p
            JOIN users u ON p.createdBy = u.userID
            WHERE p.patentID = ?
        ");
        $stmt->execute([$patentId]);
        $patent = $stmt->fetch();
        
        if (!$patent) return null;
        
        // Generate petition document content
        $petition = [
            'patent_number' => $patent['applicationNumber'],
            'title' => $patent['title'],
            'applicant_name' => $patent['firstName'] . ' ' . $patent['lastName'],
            'applicant_email' => $patent['email'],
            'reason_for_lapse' => 'Unintentional delay',
            'petition_date' => date('Y-m-d'),
            'statement' => "The undersigned hereby petitions for reinstatement of the above-identified patent which has lapsed due to unintentional delay in payment of the required maintenance fee."
        ];
        
        return $petition;
    }
}
?>