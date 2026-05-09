<?php
// controllers/AuthController.php - With Role-Based Registration

if (!class_exists('AuthController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

class AuthController {
    
    public function login() {
        header("Cache-Control: no-cache, no-store, must-revalidate");
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['passwordHash'])) {
                $_SESSION['user_id'] = $user['userID'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = ($user['firstName'] ?? '') . ' ' . ($user['lastName'] ?? '');
                
                // Get user roles
                $stmt = $db->prepare("
                    SELECT r.roleName, r.roleID 
                    FROM roles r
                    JOIN userRoles ur ON r.roleID = ur.roleID
                    WHERE ur.userID = ?
                ");
                $stmt->execute([$user['userID']]);
                $roles = $stmt->fetchAll();
                $_SESSION['roles'] = array_column($roles, 'roleName');
                $_SESSION['role_ids'] = array_column($roles, 'roleID');
                
                // Get user permissions
                $stmt = $db->prepare("
                    SELECT DISTINCT p.permissionName 
                    FROM permissions p
                    JOIN rolePermissions rp ON p.permissionID = rp.permissionID
                    JOIN userRoles ur ON rp.roleID = ur.roleID
                    WHERE ur.userID = ?
                ");
                $stmt->execute([$user['userID']]);
                $permissions = $stmt->fetchAll();
                $_SESSION['permissions'] = array_column($permissions, 'permissionName');
                
                // Update last login
                $stmt = $db->prepare("UPDATE users SET lastLogin = NOW() WHERE userID = ?");
                $stmt->execute([$user['userID']]);
                
                header('Location: /ip_patent_system/public/index.php?route=dashboard');
                exit();
            } else {
                $error = "Invalid username or password";
                include BASE_PATH . '/views/auth/login.php';
            }
        } else {
            include BASE_PATH . '/views/auth/login.php';
        }
    }
    
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            
            // Check if username exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$_POST['username']]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Username already exists";
                include BASE_PATH . '/views/auth/register.php';
                return;
            }
            
            // Check if email exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$_POST['email']]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Email already exists";
                include BASE_PATH . '/views/auth/register.php';
                return;
            }
            
            // Map role selection to role ID
            $roleMap = [
                'inventor' => 1,
                'attorney' => 2,
                'manager' => 3
            ];
            
            $selectedRole = $_POST['role'] ?? 'inventor';
            $roleId = $roleMap[$selectedRole] ?? 1;
            
            // Create user
            $passwordHash = password_hash($_POST['password'], PASSWORD_BCRYPT);
            
            $stmt = $db->prepare("
                INSERT INTO users (
                    username, email, passwordHash, firstName, lastName, 
                    department, phone, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            
            $stmt->execute([
                $_POST['username'],
                $_POST['email'],
                $passwordHash,
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['department'] ?? '',
                $_POST['phone'] ?? ''
            ]);
            
            $userId = $db->lastInsertId();
            
            // Assign the selected role
            $stmt = $db->prepare("INSERT INTO userRoles (userID, roleID) VALUES (?, ?)");
            $stmt->execute([$userId, $roleId]);
            
            // Also assign Inventor role to attorneys and managers (they can also submit disclosures)
            if ($selectedRole == 'attorney' || $selectedRole == 'manager') {
                $stmt = $db->prepare("INSERT INTO userRoles (userID, roleID) VALUES (?, 1)");
                $stmt->execute([$userId]);
            }
            
            $_SESSION['success'] = "Registration successful! You are registered as " . ucfirst($selectedRole) . ". Please login.";
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        } else {
            include BASE_PATH . '/views/auth/register.php';
        }
    }
    
    public function logout() {
        session_destroy();
        header('Location: /ip_patent_system/public/index.php?route=auth/login');
        exit();
    }
}

}
?>