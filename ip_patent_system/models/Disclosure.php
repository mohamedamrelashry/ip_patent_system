<?php
// models/Disclosure.php
require_once BASE_PATH . '/core/Model.php';

class Disclosure extends Model {
    protected $table = 'inventionDisclosures';
    
    // FR-A01: Tamper-Proof Disclosure Timestamping
    public function createWithHash($data) {
        $this->db->beginTransaction();
        try {
            $disclosureId = $this->create($data);
            
            // Generate timestamp hash
            $hash = generateTimestampHash($disclosureId, json_encode($data));
            $this->update($disclosureId, ['timestampHash' => $hash]);
            
            // Log audit
            Database::getInstance()->logAudit(
                $data['submittedBy'], 'CREATE', 'disclosure', $disclosureId, null, $data
            );
            
            $this->db->commit();
            return $disclosureId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    // FR-A07: Disclosure Approval Workflow
    public function updateStatus($disclosureId, $newStatus, $userId, $comments = null) {
        $old = $this->find($disclosureId);
        
        $data = ['status' => $newStatus];
        if ($newStatus === 'submitted') {
            $data['submittedAt'] = date('Y-m-d H:i:s');
            $data['submittedBy'] = $userId;
        } elseif ($newStatus === 'approved' || $newStatus === 'rejected') {
            $data['reviewedBy'] = $userId;
            $data['reviewedAt'] = date('Y-m-d H:i:s');
            $data['reviewComments'] = $comments;
        }
        
        $result = $this->update($disclosureId, $data);
        
        Database::getInstance()->logAudit(
            $userId, 'STATUS_CHANGE', 'disclosure', $disclosureId, 
            ['status' => $old['status']], ['status' => $newStatus]
        );
        
        return $result;
    }
    
    // FR-A02: Prior Art Tagging & Mapping
    public function addPriorArt($disclosureId, $patentId, $notes) {
        $stmt = $this->db->prepare("
            INSERT INTO priorArtMapping (disclosureID, patentID, notes, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        return $stmt->execute([$disclosureId, $patentId, $notes]);
    }
    
    // FR-A03: Inventor Contribution Weighting
    public function addInventor($disclosureId, $inventorId, $percentage, $role = null) {
        // Validate total percentage
        $stmt = $this->db->prepare("
            SELECT SUM(percentage) as total FROM disclosureContributions 
            WHERE disclosureID = ?
        ");
        $stmt->execute([$disclosureId]);
        $currentTotal = $stmt->fetch()['total'] ?? 0;
        
        if ($currentTotal + $percentage > 100) {
            throw new Exception("Total contribution cannot exceed 100%");
        }
        
        $stmt = $this->db->prepare("
            INSERT INTO disclosureContributions (disclosureID, inventorID, percentage, role)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE percentage = ?, role = ?
        ");
        return $stmt->execute([$disclosureId, $inventorId, $percentage, $role, $percentage, $role]);
    }
    
    // FR-A04: Evidence of Conception Vault
    public function addEvidence($disclosureId, $fileName, $fileKey, $fileUrl, $fileSize, $mimeType, $uploadedBy) {
        $stmt = $this->db->prepare("
            INSERT INTO fileAttachments (recordType, recordID, fileName, fileKey, fileUrl, fileSize, mimeType, uploadedBy)
            VALUES ('disclosure', ?, ?, ?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([$disclosureId, $fileName, $fileKey, $fileUrl, $fileSize, $mimeType, $uploadedBy]);
        
        Database::getInstance()->logAudit(
            $uploadedBy, 'UPLOAD_EVIDENCE', 'disclosure', $disclosureId, null, 
            ['fileName' => $fileName, 'fileKey' => $fileKey]
        );
        
        return $result;
    }
    
    // FR-A05: Technical Categorization Engine
    public function assignIPC($disclosureId, $ipcId, $isPrimary = true) {
        if ($isPrimary) {
            // Remove previous primary
            $stmt = $this->db->prepare("
                UPDATE inventionDisclosures SET ipcID = NULL WHERE disclosureID = ?
            ");
            $stmt->execute([$disclosureId]);
        }
        
        $stmt = $this->db->prepare("
            UPDATE inventionDisclosures SET ipcID = ? WHERE disclosureID = ?
        ");
        return $stmt->execute([$ipcId, $disclosureId]);
    }
    
    // FR-A06: Conflict of Interest Scanner
    public function checkConflicts($inventorIds) {
        $placeholders = implode(',', array_fill(0, count($inventorIds), '?'));
        $stmt = $this->db->prepare("
            SELECT i.*, u.department, u.organization 
            FROM inventors i
            LEFT JOIN users u ON i.userID = u.userID
            WHERE i.inventorID IN ($placeholders)
        ");
        $stmt->execute($inventorIds);
        return $stmt->fetchAll();
    }
    
    public function getInventorContributions($disclosureId) {
        $stmt = $this->db->prepare("
            SELECT i.*, dc.percentage, dc.role 
            FROM disclosureContributions dc
            JOIN inventors i ON dc.inventorID = i.inventorID
            WHERE dc.disclosureID = ?
        ");
        $stmt->execute([$disclosureId]);
        return $stmt->fetchAll();
    }
    
    public function getEvidence($disclosureId) {
        $stmt = $this->db->prepare("
            SELECT * FROM fileAttachments 
            WHERE recordType = 'disclosure' AND recordID = ?
            ORDER BY uploadedAt DESC
        ");
        $stmt->execute([$disclosureId]);
        return $stmt->fetchAll();
    }
}
?>