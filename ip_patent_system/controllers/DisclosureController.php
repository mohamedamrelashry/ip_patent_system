<?php
// controllers/DisclosureController.php - COMPLETE REPLACEMENT

if (!class_exists('DisclosureController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!class_exists('Controller')) {
    require_once BASE_PATH . '/core/Controller.php';
}
if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

class DisclosureController extends Controller {
    
    // This is the index method (list all disclosures)
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        $this->showDisclosureList();
    }
    
    // This is the create method
    public function create() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveDisclosure();
        } else {
            $this->showCreateForm();
        }
    }
    
    // This is the view method - renamed to viewDisclosure to avoid conflict
    public function viewDisclosure($disclosureId) {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        $this->showDisclosureDetails($disclosureId);
    }
    
    // Alias method to handle both 'view' and 'viewDisclosure' calls
    public function view($id = null) {
        // If called with a string that looks like a view name, treat differently
        if (is_string($id) && strpos($id, '.') !== false) {
            // This is probably a view file request, pass to parent
            parent::view($id, func_num_args() > 1 ? func_get_arg(1) : []);
        } else {
            // This is a disclosure ID
            $this->viewDisclosure($id);
        }
    }
    
    private function showDisclosureList() {
        $db = Database::getInstance()->getConnection();
        $userId = $_SESSION['user_id'];
        
        $stmt = $db->prepare("
            SELECT d.*, u.firstName, u.lastName 
            FROM inventionDisclosures d
            LEFT JOIN users u ON d.submittedBy = u.userID
            WHERE d.submittedBy = ? OR ? = 1
            ORDER BY d.created_at DESC
        ");
        $stmt->execute([$userId, $_SESSION['user_id']]);
        $disclosures = $stmt->fetchAll();
        
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Invention Disclosures - IP Patent System</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: #f5f5f5;
                }
                .header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 20px;
                }
                .header-content {
                    max-width: 1200px;
                    margin: 0 auto;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }
                .nav {
                    background: white;
                    padding: 15px 20px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
                    margin-bottom: 20px;
                }
                .nav-links {
                    max-width: 1200px;
                    margin: 0 auto;
                }
                .nav-links a {
                    color: #333;
                    text-decoration: none;
                    margin-right: 20px;
                    padding: 5px 10px;
                }
                .nav-links a:hover {
                    background: #f0f0f0;
                    border-radius: 5px;
                }
                .logout {
                    color: #dc2626 !important;
                    float: right;
                }
                .container {
                    max-width: 1200px;
                    margin: 0 auto;
                    padding: 0 20px;
                }
                .card {
                    background: white;
                    padding: 20px;
                    border-radius: 10px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    margin-bottom: 20px;
                }
                .card h2 {
                    margin-bottom: 15px;
                    color: #333;
                }
                .btn {
                    display: inline-block;
                    padding: 10px 20px;
                    background: #667eea;
                    color: white;
                    text-decoration: none;
                    border-radius: 5px;
                    margin-right: 10px;
                    border: none;
                    cursor: pointer;
                }
                .btn-primary {
                    background: #667eea;
                }
                .btn-success {
                    background: #10b981;
                }
                .btn-danger {
                    background: #ef4444;
                }
                .btn-secondary {
                    background: #6b7280;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                }
                th, td {
                    padding: 12px;
                    text-align: left;
                    border-bottom: 1px solid #ddd;
                }
                th {
                    background: #f8f9fa;
                    font-weight: 600;
                }
                .status {
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 12px;
                    font-weight: 500;
                }
                .status-draft { background: #e5e7eb; color: #374151; }
                .status-submitted { background: #dbeafe; color: #1e40af; }
                .status-under_review { background: #fef3c7; color: #92400e; }
                .status-approved { background: #d1fae5; color: #065f46; }
                .status-rejected { background: #fee2e2; color: #991b1b; }
                .actions a {
                    margin-right: 10px;
                    text-decoration: none;
                    color: #667eea;
                }
                .empty-state {
                    text-align: center;
                    padding: 40px;
                    color: #666;
                }
                .form-group {
                    margin-bottom: 20px;
                }
                label {
                    display: block;
                    margin-bottom: 8px;
                    font-weight: 500;
                    color: #333;
                }
                input[type="text"],
                textarea,
                select {
                    width: 100%;
                    padding: 10px;
                    border: 1px solid #ddd;
                    border-radius: 5px;
                    font-size: 14px;
                }
                textarea {
                    min-height: 150px;
                    resize: vertical;
                }
                .info-row {
                    display: flex;
                    padding: 10px 0;
                    border-bottom: 1px solid #eee;
                }
                .info-label {
                    width: 150px;
                    font-weight: 600;
                    color: #666;
                }
                .info-value {
                    flex: 1;
                }
                .error {
                    background: #fee2e2;
                    color: #991b1b;
                    padding: 10px;
                    border-radius: 5px;
                    margin-bottom: 20px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="header-content">
                    <div>
                        <h1>📝 Invention Disclosures</h1>
                        <p>Manage your invention disclosures</p>
                    </div>
                </div>
            </div>
            
            <div class="nav">
                <div class="nav-links">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=patent">📄 Patents</a>
                    <a href="/ip_patent_system/public/index.php?route=license">📜 Licenses</a>
                    <a href="/ip_patent_system/public/index.php?route=auth/logout" class="logout">🚪 Logout</a>
                </div>
            </div>
            
            <div class="container">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>All Disclosures</h2>
                        <a href="/ip_patent_system/public/index.php?route=disclosure/create" class="btn btn-primary">+ New Disclosure</a>
                    </div>
                    
                    <?php if (count($disclosures) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Submitted By</th>
                                    <th>Submitted Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($disclosures as $disclosure): ?>
                                    <tr>
                                        <td><?php echo $disclosure['disclosureID']; ?></td>
                                        <td><?php echo htmlspecialchars(substr($disclosure['title'], 0, 50)); ?></td>
                                        <td><?php echo htmlspecialchars($disclosure['firstName'] . ' ' . $disclosure['lastName']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($disclosure['created_at'])); ?></td>
                                        <td>
                                            <span class="status status-<?php echo $disclosure['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $disclosure['status'])); ?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <a href="/ip_patent_system/public/index.php?route=disclosure/view&id=<?php echo $disclosure['disclosureID']; ?>">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No invention disclosures found.</p>
                            <a href="/ip_patent_system/public/index.php?route=disclosure/create" class="btn btn-primary">Create your first disclosure</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
    
    private function showCreateForm() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM ipcTaxonomy ORDER BY category, subCategory");
        $ipcTaxonomy = $stmt->fetchAll();
        
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>New Invention Disclosure - IP Patent System</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: #f5f5f5;
                }
                .header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 20px;
                }
                .header-content {
                    max-width: 1200px;
                    margin: 0 auto;
                }
                .nav {
                    background: white;
                    padding: 15px 20px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
                    margin-bottom: 20px;
                }
                .nav-links {
                    max-width: 1200px;
                    margin: 0 auto;
                }
                .nav-links a {
                    color: #333;
                    text-decoration: none;
                    margin-right: 20px;
                    padding: 5px 10px;
                }
                .container {
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 0 20px;
                }
                .card {
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    margin-bottom: 20px;
                }
                .form-group {
                    margin-bottom: 20px;
                }
                label {
                    display: block;
                    margin-bottom: 8px;
                    font-weight: 500;
                    color: #333;
                }
                input[type="text"],
                textarea,
                select {
                    width: 100%;
                    padding: 10px;
                    border: 1px solid #ddd;
                    border-radius: 5px;
                    font-size: 14px;
                }
                textarea {
                    min-height: 150px;
                    resize: vertical;
                }
                .btn {
                    display: inline-block;
                    padding: 10px 20px;
                    background: #667eea;
                    color: white;
                    text-decoration: none;
                    border-radius: 5px;
                    border: none;
                    cursor: pointer;
                }
                .btn-primary {
                    background: #667eea;
                }
                .btn-secondary {
                    background: #6b7280;
                }
                h2 {
                    margin-bottom: 20px;
                    color: #333;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="header-content">
                    <h1>📝 New Invention Disclosure</h1>
                    <p>Document your invention and establish priority date</p>
                </div>
            </div>
            
            <div class="nav">
                <div class="nav-links">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=patent">📄 Patents</a>
                    <a href="/ip_patent_system/public/index.php?route=auth/logout">🚪 Logout</a>
                </div>
            </div>
            
            <div class="container">
                <div class="card">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Title *</label>
                            <input type="text" name="title" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Description *</label>
                            <textarea name="description" placeholder="Describe your invention in detail..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>IPC Classification</label>
                            <select name="ipcID">
                                <option value="">Select IPC Category</option>
                                <?php foreach ($ipcTaxonomy as $ipc): ?>
                                    <option value="<?php echo $ipc['ipcID']; ?>">
                                        <?php echo htmlspecialchars($ipc['category'] . ' - ' . ($ipc['subCategory'] ?? '') . ' - ' . $ipc['description']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div style="margin-top: 30px;">
                            <button type="submit" class="btn btn-primary">Save Disclosure</button>
                            <a href="/ip_patent_system/public/index.php?route=disclosure" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
    
    private function saveDisclosure() {
        $db = Database::getInstance()->getConnection();
        
        try {
            $stmt = $db->prepare("
                INSERT INTO inventionDisclosures (title, description, submittedBy, status, ipcID, submittedAt, created_at)
                VALUES (?, ?, ?, 'draft', ?, NOW(), NOW())
            ");
            $stmt->execute([
                $_POST['title'],
                $_POST['description'],
                $_SESSION['user_id'],
                !empty($_POST['ipcID']) ? $_POST['ipcID'] : null
            ]);
            
            $disclosureId = $db->lastInsertId();
            
            // Generate timestamp hash (FR-A01)
            $hash = hash('sha256', $disclosureId . $_POST['title'] . time());
            $stmt = $db->prepare("UPDATE inventionDisclosures SET timestampHash = ? WHERE disclosureID = ?");
            $stmt->execute([$hash, $disclosureId]);
            
            echo "<script>alert('Disclosure saved successfully!'); window.location.href='/ip_patent_system/public/index.php?route=disclosure/view&id={$disclosureId}';</script>";
            exit();
        } catch (Exception $e) {
            echo "<div class='error' style='max-width:800px; margin:20px auto;'>Error: " . $e->getMessage() . "</div>";
            $this->showCreateForm();
        }
    }
    
    private function showDisclosureDetails($disclosureId) {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            SELECT d.*, u.firstName, u.lastName, u.email 
            FROM inventionDisclosures d
            LEFT JOIN users u ON d.submittedBy = u.userID
            WHERE d.disclosureID = ?
        ");
        $stmt->execute([$disclosureId]);
        $disclosure = $stmt->fetch();
        
        if (!$disclosure) {
            echo "<p>Disclosure not found.</p>";
            return;
        }
        
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>View Disclosure - IP Patent System</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: #f5f5f5;
                }
                .header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 20px;
                }
                .nav {
                    background: white;
                    padding: 15px 20px;
                    margin-bottom: 20px;
                }
                .nav-links {
                    max-width: 1200px;
                    margin: 0 auto;
                }
                .nav-links a {
                    color: #333;
                    text-decoration: none;
                    margin-right: 20px;
                    padding: 5px 10px;
                }
                .container {
                    max-width: 1000px;
                    margin: 0 auto;
                    padding: 0 20px;
                }
                .card {
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    margin-bottom: 20px;
                }
                .status {
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 12px;
                }
                .status-draft { background: #e5e7eb; color: #374151; }
                .status-submitted { background: #dbeafe; color: #1e40af; }
                .status-under_review { background: #fef3c7; color: #92400e; }
                .status-approved { background: #d1fae5; color: #065f46; }
                .status-rejected { background: #fee2e2; color: #991b1b; }
                .info-row {
                    display: flex;
                    padding: 10px 0;
                    border-bottom: 1px solid #eee;
                }
                .info-label {
                    width: 150px;
                    font-weight: 600;
                    color: #666;
                }
                .info-value {
                    flex: 1;
                }
                .btn {
                    display: inline-block;
                    padding: 10px 20px;
                    background: #667eea;
                    color: white;
                    text-decoration: none;
                    border-radius: 5px;
                    margin-right: 10px;
                }
                .btn-secondary {
                    background: #6b7280;
                }
                code {
                    background: #f0f0f0;
                    padding: 2px 5px;
                    border-radius: 3px;
                    font-size: 12px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="container">
                    <h1>📄 Invention Disclosure Details</h1>
                    <p>ID: <?php echo $disclosure['disclosureID']; ?></p>
                </div>
            </div>
            
            <div class="nav">
                <div class="container">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Back to Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=auth/logout" style="float:right;">🚪 Logout</a>
                </div>
            </div>
            
            <div class="container">
                <div class="card">
                    <div class="info-row">
                        <div class="info-label">Title:</div>
                        <div class="info-value"><?php echo htmlspecialchars($disclosure['title']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Status:</div>
                        <div class="info-value">
                            <span class="status status-<?php echo $disclosure['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $disclosure['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Submitted By:</div>
                        <div class="info-value"><?php echo htmlspecialchars($disclosure['firstName'] . ' ' . $disclosure['lastName']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Submitted Date:</div>
                        <div class="info-value"><?php echo date('Y-m-d H:i:s', strtotime($disclosure['submittedAt'])); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Description:</div>
                        <div class="info-value"><?php echo nl2br(htmlspecialchars($disclosure['description'])); ?></div>
                    </div>
                    <?php if ($disclosure['timestampHash']): ?>
                        <div class="info-row">
                            <div class="info-label">Digital Fingerprint:</div>
                            <div class="info-value"><code><?php echo substr($disclosure['timestampHash'], 0, 32); ?>...</code></div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="card">
                    <a href="/ip_patent_system/public/index.php?route=disclosure" class="btn btn-secondary">Back to List</a>
                    <a href="/ip_patent_system/public/index.php?route=patent/create&disclosure_id=<?php echo $disclosure['disclosureID']; ?>" class="btn">File Patent Application</a>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}

}
?>