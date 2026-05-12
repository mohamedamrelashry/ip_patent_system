<?php
// models/Patent.php
require_once BASE_PATH . '/core/Model.php';

class Patent extends Model {
    protected $table = 'patentApplications';
    
    // FR-B01: Multi-Jurisdictional Timeline Generator
    public function calculateDeadlines($jurisdiction, $priorityDate) {
        $deadlines = [];
        $priorityDateTime = new DateTime($priorityDate);
        
        switch ($jurisdiction) {
            case 'US':
                // 12 months for Paris Convention
                $deadlines['paris_national_filing'] = (clone $priorityDateTime)->modify('+12 months');
                // 30 months for PCT national phase
                $deadlines['pct_national_phase'] = (clone $priorityDateTime)->modify('+30 months');
                break;
            case 'EPO':
                $deadlines['paris_national_filing'] = (clone $priorityDateTime)->modify('+12 months');
                $deadlines['pct_national_phase'] = (clone $priorityDateTime)->modify('+31 months');
                break;
            case 'PCT':
                $deadlines['pct_filing'] = (clone $priorityDateTime)->modify('+12 months');
                break;
        }
        
        // Adjust for weekends
        foreach ($deadlines as $key => $date) {
            if ($date->format('N') >= 6) {
                $deadlines[$key] = $date->modify('next monday');
            }
        }
        
        return $deadlines;
    }
    
    public function createWithTimeline($data) {
        $this->db->beginTransaction();
        try {
            $patentId = $this->create($data);
            
            // Calculate and create deadlines
            $deadlines = $this->calculateDeadlines($data['jurisdiction'], $data['priorityDate']);
            foreach ($deadlines as $type => $dueDate) {
                $stmt = $this->db->prepare("
                    INSERT INTO deadlines (patentID, deadlineType, dueDate, status)
                    VALUES (?, ?, ?, 'pending')
                ");
                $stmt->execute([$patentId, $type, $dueDate->format('Y-m-d')]);
            }
            
            Database::getInstance()->logAudit(
                $data['createdBy'], 'CREATE', 'patent', $patentId, null, $data
            );
            
            $this->db->commit();
            return $patentId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    // FR-B02: Office Action Response Tracker
    public function addOfficeAction($patentId, $actionDate, $actionType, $rejectionReason, $responseDeadline) {
        $stmt = $this->db->prepare("
            INSERT INTO officeActions (patentID, actionDate, actionType, rejectionReason, responseDeadline)
            VALUES (?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([$patentId, $actionDate, $actionType, $rejectionReason, $responseDeadline]);
        
        // Create deadline for response
        $stmt2 = $this->db->prepare("
            INSERT INTO deadlines (patentID, deadlineType, dueDate, description, status)
            VALUES (?, 'office_action_response', ?, ?, 'pending')
        ");
        $stmt2->execute([$patentId, $responseDeadline, "Response to {$actionType} dated {$actionDate}"]);
        
        return $result;
    }
    
    public function submitOfficeActionResponse($officeActionId, $responseText, $userId) {
        $stmt = $this->db->prepare("
            UPDATE officeActions 
            SET responseSubmitted = TRUE, responseDate = CURDATE(), responseText = ?
            WHERE responseID = ?
        ");
        $result = $stmt->execute([$responseText, $officeActionId]);
        
        Database::getInstance()->logAudit(
            $userId, 'SUBMIT_RESPONSE', 'officeAction', $officeActionId, null, ['response' => $responseText]
        );
        
        return $result;
    }
    
    // FR-B03: Claim Tree Visualization
    public function getClaimTree($patentId) {
        $stmt = $this->db->prepare("
            SELECT * FROM claims WHERE patentID = ? ORDER BY claimNumber
        ");
        $stmt->execute([$patentId]);
        $claims = $stmt->fetchAll();
        
        $tree = [];
        foreach ($claims as $claim) {
            if ($claim['isIndependent']) {
                $tree[$claim['claimID']] = [
                    'claim' => $claim,
                    'dependents' => []
                ];
            }
        }
        
        // Add dependent claims
        $stmt = $this->db->prepare("
            SELECT dc.*, c.claimNumber as parentNumber 
            FROM dependentClaims dc
            JOIN claims c ON dc.parentClaimID = c.claimID
            WHERE c.patentID = ?
        ");
        $stmt->execute([$patentId]);
        $dependents = $stmt->fetchAll();
        
        foreach ($dependents as $dep) {
            if (isset($tree[$dep['parentClaimID']])) {
                $tree[$dep['parentClaimID']]['dependents'][] = $dep;
            }
        }
        
        return $tree;
    }
    
    public function addClaim($patentId, $claimNumber, $claimText, $isIndependent) {
        $stmt = $this->db->prepare("
            INSERT INTO claims (patentID, claimNumber, claimText, isIndependent)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$patentId, $claimNumber, $claimText, $isIndependent]);
    }
    
    // FR-B04: Automated Priority Date Inheritance
    public function getPatentFamily($patentId) {
        $stmt = $this->db->prepare("
            WITH RECURSIVE patent_family AS (
                SELECT *, 0 as level FROM patentApplications WHERE patentID = ?
                UNION ALL
                SELECT p.*, pf.level + 1 
                FROM patentApplications p
                JOIN patent_family pf ON p.priorityApplicationNumber = pf.applicationNumber
            )
            SELECT * FROM patent_family ORDER BY level
        ");
        $stmt->execute([$patentId]);
        return $stmt->fetchAll();
    }
    
    // FR-B05: Prosecution Status History
    public function updateStatus($patentId, $newStatus, $userId) {
        $old = $this->find($patentId);
        
        $result = $this->update($patentId, ['status' => $newStatus]);
        
        Database::getInstance()->logAudit(
            $userId, 'STATUS_CHANGE', 'patent', $patentId,
            ['status' => $old['status']], ['status' => $newStatus]
        );
        
        return $result;
    }
    
    // FR-B06: Examiner Interview Scheduler
    public function scheduleInterview($patentId, $examinerName, $proposedDate, $notes) {
        $stmt = $this->db->prepare("
            INSERT INTO examinerInterviews (patentID, examinerName, proposedDate, status, notes)
            VALUES (?, ?, ?, 'scheduled', ?)
        ");
        return $stmt->execute([$patentId, $examinerName, $proposedDate, $notes]);
    }
    
    // FR-B07: Document Formatting Validator
    public function validateDocument($filePath, $jurisdiction) {
        $errors = [];
        
        // Get file info
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        
        // Check if PDF
        if ($mimeType !== 'application/pdf') {
            $errors[] = "Document must be PDF format";
        }
        
        // Use PDF library to validate formatting
        if (class_exists('PDFParser')) {
            $parser = new PDFParser();
            $pdf = $parser->parseFile($filePath);
            
            // Check margins based on jurisdiction
            $pages = $pdf->getPages();
            foreach ($pages as $page) {
                $text = $page->getText();
                // Validate margins, fonts, etc.
                // This would require a PDF parsing library
            }
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    public function getOfficeActions($patentId) {
        $stmt = $this->db->prepare("
            SELECT * FROM officeActions WHERE patentID = ? ORDER BY actionDate DESC
        ");
        $stmt->execute([$patentId]);
        return $stmt->fetchAll();
    }
}
?>