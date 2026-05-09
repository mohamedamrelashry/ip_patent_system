<?php
// core/Database.php

// Check if class already exists to prevent duplicate declaration
if (!class_exists('Database')) {

class Database {
    private static $instance = null;
    private $connection;
    
    private $host = 'localhost';
    private $dbname = 'ip_patent_system';
    private $username = 'root';
    private $password = '';
    
    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    public function logAudit($userId, $action, $entityType, $entityId, $oldValues = null, $newValues = null, $ipAddress = null) {
        try {
            // Check if auditTrail table exists
            $sql = "INSERT INTO auditTrail (userID, action, entityType, entityID, oldValues, newValues, ipAddress, userAgent) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->connection->prepare($sql);
            return $stmt->execute([
                $userId, $action, $entityType, $entityId, 
                json_encode($oldValues), json_encode($newValues), 
                $ipAddress ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (Exception $e) {
            // Log error but don't break the application
            error_log("Audit log failed: " . $e->getMessage());
            return false;
        }
    }
}

} // End of class_exists check
?>