<?php
// models/User.php

// Prevent duplicate declaration
if (!class_exists('User')) {

// Define BASE_PATH if not defined
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Load required files only if not already loaded
if (!class_exists('Model')) {
    require_once BASE_PATH . '/core/Model.php';
}

class User extends Model {
    protected $table = 'users';
    protected $primaryKey = 'userID';
    
    public function __construct() {
        parent::__construct();
    }
    
    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    
    public function findByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }
    
    public function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET lastLogin = NOW() WHERE {$this->primaryKey} = ?");
        return $stmt->execute([$userId]);
    }
    
    public function getUsersWithRoles() {
        $stmt = $this->db->prepare("
            SELECT u.*, GROUP_CONCAT(r.roleName) as roles
            FROM {$this->table} u
            LEFT JOIN userRoles ur ON u.{$this->primaryKey} = ur.userID
            LEFT JOIN roles r ON ur.roleID = r.roleID
            GROUP BY u.{$this->primaryKey}
            ORDER BY u.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

} // End of class_exists check
?>