<?php
// models/Analytics.php
require_once BASE_PATH . '/core/Model.php';

class Analytics extends Model {
    
    // FR-E01: IP Strength Scoring Algorithm
    public function calculateIPStrength($patentId) {
        $stmt = $this->db->prepare("
            SELECT p.*, 
                   COUNT(DISTINCT c.claimID) as claim_count,
                   COUNT(DISTINCT la.agreementID) as license_count,
                   (SELECT COUNT(*) FROM patentApplications WHERE priorityApplicationNumber = p.applicationNumber) as family_size
            FROM patentApplications p
            LEFT JOIN claims c ON p.patentID = c.patentID
            LEFT JOIN licenseAgreements la ON p.patentID = la.patentID AND la.status = 'active'
            WHERE p.patentID = ?
            GROUP BY p.patentID
        ");
        $stmt->execute([$patentId]);
        $patent = $stmt->fetch();
        
        if (!$patent) return null;
        
        $score = 0;
        
        // Weight: Number of claims (max 20 points)
        $score += min($patent['claim_count'] * 2, 20);
        
        // Weight: Years of protection remaining (max 20 points)
        if ($patent['expirationDate']) {
            $yearsRemaining = (new DateTime($patent['expirationDate']))->diff(new DateTime())->y;
            $score += min($yearsRemaining, 20);
        }
        
        // Weight: Number of jurisdictions covered (max 20 points)
        $stmt2 = $this->db->prepare("
            SELECT COUNT(DISTINCT jurisdiction) as jurisdiction_count 
            FROM patentApplications 
            WHERE priorityApplicationNumber = ? OR applicationNumber = ?
        ");
        $stmt2->execute([$patent['applicationNumber'], $patent['applicationNumber']]);
        $jurisdictionCount = $stmt2->fetch()['jurisdiction_count'] ?? 1;
        $score += min($jurisdictionCount * 5, 20);
        
        // Weight: Number of active licenses (max 20 points)
        $score += min($patent['license_count'] * 10, 20);
        
        // Weight: Family size (max 20 points)
        $score += min($patent['family_size'] * 4, 20);
        
        return [
            'patent_id' => $patentId,
            'total_score' => $score,
            'breakdown' => [
                'claims' => min($patent['claim_count'] * 2, 20),
                'protection_remaining' => min($yearsRemaining ?? 0, 20),
                'jurisdictions' => min($jurisdictionCount * 5, 20),
                'licenses' => min($patent['license_count'] * 10, 20),
                'family_size' => min($patent['family_size'] * 4, 20)
            ]
        ];
    }
    
    // FR-E02: Family Tree Generator
    public function getPatentFamilyTree($patentId) {
        $stmt = $this->db->prepare("
            WITH RECURSIVE family_tree AS (
                SELECT patentID, applicationNumber, title, status, filingDate, 
                       priorityApplicationNumber, 0 as depth
                FROM patentApplications
                WHERE patentID = ?
                
                UNION ALL
                
                SELECT p.patentID, p.applicationNumber, p.title, p.status, p.filingDate,
                       p.priorityApplicationNumber, ft.depth + 1
                FROM patentApplications p
                JOIN family_tree ft ON p.priorityApplicationNumber = ft.applicationNumber
                WHERE ft.depth < 10
            )
            SELECT * FROM family_tree ORDER BY depth, filingDate
        ");
        $stmt->execute([$patentId]);
        $results = $stmt->fetchAll();
        
        // Build hierarchical structure
        $tree = [];
        $nodes = [];
        
        foreach ($results as $patent) {
            $nodes[$patent['applicationNumber']] = [
                'id' => $patent['patentID'],
                'number' => $patent['applicationNumber'],
                'title' => $patent['title'],
                'status' => $patent['status'],
                'filing_date' => $patent['filingDate'],
                'children' => []
            ];
        }
        
        foreach ($results as $patent) {
            if ($patent['priorityApplicationNumber'] && isset($nodes[$patent['priorityApplicationNumber']])) {
                $nodes[$patent['priorityApplicationNumber']]['children'][] = &$nodes[$patent['applicationNumber']];
            } else {
                $tree[] = &$nodes[$patent['applicationNumber']];
            }
        }
        
        return $tree;
    }
    
    // FR-E03: Strategic Gap Analysis
    public function performGapAnalysis($portfolioId, $competitorPortfolio) {
        // Get current portfolio IPC classifications
        $stmt = $this->db->prepare("
            SELECT DISTINCT ipcID, c.category, c.subCategory 
            FROM inventionDisclosures d
            JOIN ipcTaxonomy c ON d.ipcID = c.ipcID
            WHERE d.status = 'approved'
        ");
        $stmt->execute();
        $myClassifications = $stmt->fetchAll();
        
        $myCategories = array_column($myClassifications, 'category');
        $competitorCategories = array_keys($competitorPortfolio);
        
        // Find gaps
        $gaps = array_diff($competitorCategories, $myCategories);
        $overlaps = array_intersect($myCategories, $competitorCategories);
        
        return [
            'total_my_patents' => count($myClassifications),
            'total_competitor_patents' => array_sum($competitorPortfolio),
            'gaps' => $gaps,
            'overlaps' => $overlaps,
            'recommendations' => $this->generateGapRecommendations($gaps)
        ];
    }
    
    private function generateGapRecommendations($gaps) {
        $recommendations = [];
        foreach ($gaps as $gap) {
            $recommendations[] = [
                'ipc_category' => $gap,
                'recommendation' => "Consider filing patents in IPC category {$gap} to strengthen portfolio",
                'priority' => 'high'
            ];
        }
        return $recommendations;
    }
    
    // FR-E04: Portfolio Valuation Simulator
    public function calculatePortfolioValue($patentIds, $valuationModel = 'default') {
        $totalValue = 0;
        $patentValues = [];
        
        foreach ($patentIds as $patentId) {
            $strength = $this->calculateIPStrength($patentId);
            
            // Get revenue attributed to patent
            $stmt = $this->db->prepare("
                SELECT SUM(amount) as total_revenue 
                FROM paymentRecords pr
                JOIN licenseAgreements la ON pr.agreementID = la.agreementID
                WHERE la.patentID = ?
            ");
            $stmt->execute([$patentId]);
            $revenue = $stmt->fetch()['total_revenue'] ?? 0;
            
            // Get remaining protection years
            $stmt2 = $this->db->prepare("
                SELECT expirationDate FROM patentApplications WHERE patentID = ?
            ");
            $stmt2->execute([$patentId]);
            $expiration = $stmt2->fetch()['expirationDate'];
            $yearsRemaining = $expiration ? max(0, (new DateTime($expiration))->diff(new DateTime())->y) : 0;
            
            // Calculate value
            $value = $revenue * $yearsRemaining * ($strength['total_score'] / 100);
            $patentValues[] = [
                'patent_id' => $patentId,
                'strength_score' => $strength['total_score'],
                'annual_revenue' => $revenue,
                'years_remaining' => $yearsRemaining,
                'estimated_value' => round($value, 2)
            ];
            $totalValue += $value;
        }
        
        return [
            'total_portfolio_value' => round($totalValue, 2),
            'patents' => $patentValues,
            'valuation_date' => date('Y-m-d'),
            'model_used' => $valuationModel
        ];
    }
    
    // FR-E05: Bulk Action Processor
    public function bulkUpdatePatents($patentIds, $updates, $userId) {
        $results = [
            'success' => [],
            'failed' => []
        ];
        
        $this->db->beginTransaction();
        
        try {
            foreach ($patentIds as $patentId) {
                $old = $this->getPatentData($patentId);
                
                $sql = "UPDATE patentApplications SET ";
                $params = [];
                foreach ($updates as $field => $value) {
                    $sql .= "$field = ?, ";
                    $params[] = $value;
                }
                $sql = rtrim($sql, ', ');
                $sql .= " WHERE patentID = ?";
                $params[] = $patentId;
                
                $stmt = $this->db->prepare($sql);
                if ($stmt->execute($params)) {
                    $results['success'][] = $patentId;
                    
                    Database::getInstance()->logAudit(
                        $userId, 'BULK_UPDATE', 'patent', $patentId, $old, $updates
                    );
                } else {
                    $results['failed'][] = $patentId;
                }
            }
            
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            $results['error'] = $e->getMessage();
        }
        
        return $results;
    }
    
    private function getPatentData($patentId) {
        $stmt = $this->db->prepare("SELECT * FROM patentApplications WHERE patentID = ?");
        $stmt->execute([$patentId]);
        return $stmt->fetch();
    }
    
    // FR-E06: Custom Report Builder
    public function generateCustomReport($fields, $filters, $format = 'csv') {
        $sql = "SELECT " . implode(', ', $fields) . " FROM patentApplications p";
        $sql .= " LEFT JOIN inventionDisclosures d ON p.disclosureID = d.disclosureID";
        $sql .= " LEFT JOIN licenseAgreements l ON p.patentID = l.patentID";
        
        $where = [];
        $params = [];
        
        foreach ($filters as $field => $value) {
            if (strpos($field, 'date') !== false) {
                $where[] = "$field BETWEEN ? AND ?";
                $params[] = $value['start'];
                $params[] = $value['end'];
            } else {
                $where[] = "$field = ?";
                $params[] = $value;
            }
        }
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
        
        if ($format === 'csv') {
            return $this->exportToCSV($data, $fields);
        } else {
            return $this->exportToPDF($data, $fields);
        }
    }
    
    private function exportToCSV($data, $headers) {
        $output = fopen('php://temp', 'r+');
        fputcsv($output, $headers);
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }
    
    private function exportToPDF($data, $headers) {
        // PDF generation would require a library like Dompdf
        // This is a placeholder
        return ['message' => 'PDF generation requires additional library', 'data' => $data];
    }
    
    // FR-E07: Litigation History Logger
    public function addLitigation($patentId, $caseNumber, $caseType, $jurisdiction, $filingDate, $parties, $status) {
        $stmt = $this->db->prepare("
            INSERT INTO litigations (patentID, caseNumber, caseType, jurisdiction, filingDate, parties, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$patentId, $caseNumber, $caseType, $jurisdiction, $filingDate, json_encode($parties), $status]);
    }
    
    public function getLitigationHistory($patentId) {
        $stmt = $this->db->prepare("
            SELECT * FROM litigations WHERE patentID = ? ORDER BY filingDate DESC
        ");
        $stmt->execute([$patentId]);
        return $stmt->fetchAll();
    }
    
    public function getPortfolioSummary() {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_patents,
                SUM(CASE WHEN status = 'granted' THEN 1 ELSE 0 END) as granted,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                COUNT(DISTINCT jurisdiction) as jurisdictions,
                COUNT(DISTINCT DATE_FORMAT(filingDate, '%Y')) as filing_years
            FROM patentApplications
        ");
        $stmt->execute();
        return $stmt->fetch();
    }
    
    public function getPendingDeadlines() {
        $stmt = $this->db->prepare("
            SELECT d.*, p.applicationNumber, p.title
            FROM deadlines d
            JOIN patentApplications p ON d.patentID = p.patentID
            WHERE d.status = 'pending' AND d.dueDate >= CURDATE()
            ORDER BY d.dueDate ASC
            LIMIT 50
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>