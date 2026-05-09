<?php
// controllers/AdminController.php - Complete Working Version

if (!class_exists('AdminController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

class AdminController {
    
    public function manageUsers() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        // Check if user has admin role
        if (!in_array('Admin', $_SESSION['roles'] ?? [])) {
            echo "<h1>Access Denied</h1>";
            echo "<p>You do not have permission to access this page.</p>";
            echo "<a href='/ip_patent_system/public/index.php?route=dashboard'>Back to Dashboard</a>";
            exit();
        }
        
        $db = Database::getInstance()->getConnection();
        
        // Handle role assignment
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            if ($_POST['action'] === 'update_role') {
                $userId = $_POST['user_id'];
                $roleId = $_POST['role_id'];
                
                // Check if user already has this role
                $stmt = $db->prepare("SELECT COUNT(*) FROM userRoles WHERE userID = ? AND roleID = ?");
                $stmt->execute([$userId, $roleId]);
                if ($stmt->fetchColumn() == 0) {
                    $stmt = $db->prepare("INSERT INTO userRoles (userID, roleID) VALUES (?, ?)");
                    $stmt->execute([$userId, $roleId]);
                    $message = "Role assigned successfully!";
                } else {
                    $message = "User already has this role!";
                }
            }
            
            if ($_POST['action'] === 'remove_role') {
                $userId = $_POST['user_id'];
                $roleId = $_POST['role_id'];
                
                // Don't allow removing last admin role
                if ($roleId == 4) {
                    $stmt = $db->prepare("SELECT COUNT(*) FROM userRoles WHERE roleID = 4");
                    $stmt->execute();
                    if ($stmt->fetchColumn() <= 1) {
                        $error = "Cannot remove the last admin role!";
                    }
                }
                
                if (!isset($error)) {
                    $stmt = $db->prepare("DELETE FROM userRoles WHERE userID = ? AND roleID = ?");
                    $stmt->execute([$userId, $roleId]);
                    $message = "Role removed successfully!";
                }
            }
            
            if ($_POST['action'] === 'toggle_status') {
                $userId = $_POST['user_id'];
                $newStatus = $_POST['status'];
                $stmt = $db->prepare("UPDATE users SET status = ? WHERE userID = ?");
                $stmt->execute([$newStatus, $userId]);
                $message = "User status updated!";
            }
        }
        
        // Get all users with their roles
        $stmt = $db->query("
            SELECT u.*, GROUP_CONCAT(DISTINCT r.roleName) as role_names,
                   GROUP_CONCAT(DISTINCT r.roleID) as role_ids
            FROM users u
            LEFT JOIN userRoles ur ON u.userID = ur.userID
            LEFT JOIN roles r ON ur.roleID = r.roleID
            GROUP BY u.userID
            ORDER BY u.userID
        ");
        $users = $stmt->fetchAll();
        
        // Get all roles
        $stmt = $db->query("SELECT * FROM roles ORDER BY roleID");
        $roles = $stmt->fetchAll();
        
        $this->renderHeader("Manage Users");
        ?>
        <div class="container">
            <?php if (isset($message)): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <h2>👥 User Management</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Current Roles</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['userID']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['firstName'] . ' ' . $user['lastName']); ?></td>
                                <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="status status-<?php echo $user['status']; ?>">
                                        <?php echo $user['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $roleNames = explode(',', $user['role_names'] ?? '');
                                    foreach ($roleNames as $roleName):
                                        if (trim($roleName)):
                                    ?>
                                        <span class="badge"><?php echo htmlspecialchars(trim($roleName)); ?></span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </td>
                                <td>
                                    <button onclick="showRoleModal(<?php echo $user['userID']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" class="btn btn-sm">Assign Role</button>
                                    <button onclick="toggleUserStatus(<?php echo $user['userID']; ?>, '<?php echo $user['status']; ?>')" class="btn btn-sm btn-warning">
                                        <?php echo $user['status'] == 'active' ? 'Suspend' : 'Activate'; ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Role Assignment Modal -->
        <div id="roleModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
            <div style="background:white; max-width:400px; margin:100px auto; padding:30px; border-radius:10px;">
                <h3>Assign Role to <span id="modalUsername"></span></h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_role">
                    <input type="hidden" name="user_id" id="modalUserId">
                    <div class="form-group">
                        <label>Select Role:</label>
                        <select name="role_id" class="form-control" required>
                            <option value="">-- Select Role --</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['roleID']; ?>">
                                    <?php echo $role['roleName']; ?> - <?php echo $role['description']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Assign Role</button>
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
                </form>
            </div>
        </div>
        
        <script>
        function showRoleModal(userId, username) {
            document.getElementById('modalUserId').value = userId;
            document.getElementById('modalUsername').innerText = username;
            document.getElementById('roleModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('roleModal').style.display = 'none';
        }
        
        function toggleUserStatus(userId, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'suspended' : 'active';
            if (confirm('Change user status to ' + newStatus + '?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="user_id" value="${userId}">
                    <input type="hidden" name="status" value="${newStatus}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        </script>
        <?php
        $this->renderFooter();
    }
    
    public function auditTrail() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        if (!in_array('Admin', $_SESSION['roles'] ?? [])) {
            echo "<h1>Access Denied</h1>";
            echo "<p>You do not have permission to access this page.</p>";
            echo "<a href='/ip_patent_system/public/index.php?route=dashboard'>Back to Dashboard</a>";
            exit();
        }
        
        $db = Database::getInstance()->getConnection();
        
        // Get audit records
        $stmt = $db->query("
            SELECT a.*, u.username 
            FROM auditTrail a
            LEFT JOIN users u ON a.userID = u.userID
            ORDER BY a.eventTime DESC
            LIMIT 100
        ");
        $audits = $stmt->fetchAll();
        
        $this->renderHeader("Audit Trail");
        ?>
        <div class="container">
            <div class="card">
                <h2>📜 System Audit Trail</h2>
                <p>All user actions are logged here for security and compliance.</p>
                
                <?php if (count($audits) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Entity Type</th>
                                <th>Entity ID</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($audits as $audit): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($audit['eventTime'])); ?></td>
                                    <td><?php echo htmlspecialchars($audit['username'] ?? 'System'); ?></td>
                                    <td><span class="badge"><?php echo htmlspecialchars($audit['action']); ?></span></td>
                                    <td><?php echo htmlspecialchars($audit['entityType']); ?></td>
                                    <td><?php echo $audit['entityID']; ?></td>
                                    <td><?php echo htmlspecialchars($audit['ipAddress'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No audit records found.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $this->renderFooter();
    }
    
    private function renderHeader($title) {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title><?php echo $title; ?> - IP Patent System</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; }
                .nav { background: white; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
                .nav a { color: #333; text-decoration: none; margin-right: 20px; padding: 5px 10px; }
                .nav a:hover { background: #f0f0f0; border-radius: 5px; }
                .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
                .card { background: white; padding: 25px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .btn { display: inline-block; padding: 8px 15px; border-radius: 5px; text-decoration: none; border: none; cursor: pointer; font-size: 14px; }
                .btn-primary { background: #667eea; color: white; }
                .btn-warning { background: #f59e0b; color: white; }
                .btn-sm { padding: 5px 10px; font-size: 12px; }
                .btn-secondary { background: #6b7280; color: white; }
                .data-table { width: 100%; border-collapse: collapse; }
                .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                .data-table th { background: #f8f9fa; }
                .status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                .status-active { background: #d1fae5; color: #065f46; }
                .status-suspended { background: #fee2e2; color: #991b1b; }
                .badge { display: inline-block; padding: 3px 6px; border-radius: 3px; font-size: 11px; margin: 2px; background: #e5e7eb; }
                .alert { padding: 12px; border-radius: 5px; margin-bottom: 20px; }
                .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
                .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
                .form-group { margin-bottom: 15px; }
                .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
                .logout { float: right; color: #dc2626 !important; }
                h2 { margin-bottom: 20px; color: #333; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="container">
                    <h1>👑 Admin Panel</h1>
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></p>
                </div>
            </div>
            <div class="nav">
                <div class="container">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=patent">📄 Patents</a>
                    <a href="/ip_patent_system/public/index.php?route=license">📜 Licenses</a>
                    <a href="/ip_patent_system/public/index.php?route=admin/users">👥 Users</a>
                    <a href="/ip_patent_system/public/index.php?route=admin/audit">📋 Audit</a>
                    <a href="/ip_patent_system/public/index.php?route=auth/logout" class="logout">🚪 Logout</a>
                </div>
            </div>
        <?php
    }
    
    private function renderFooter() {
        ?>
        </body>
        </html>
        <?php
    }
}

}
?>