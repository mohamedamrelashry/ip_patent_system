<?php
// controllers/PatentController.php - Complete working version

if (!class_exists('PatentController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

class PatentController {
    
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        $this->showList();
    }
    
    public function create() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->save();
        } else {
            $this->showForm();
        }
    }
    
    public function view($id) {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        $this->showDetails($id);
    }
    
    private function showList() {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            SELECT p.*, u.firstName, u.lastName, d.title as disclosure_title
            FROM patentApplications p
            LEFT JOIN users u ON p.createdBy = u.userID
            LEFT JOIN inventionDisclosures d ON p.disclosureID = d.disclosureID
            ORDER BY p.created_at DESC
        ");
        $stmt->execute();
        $patents = $stmt->fetchAll();
        
        $this->renderHeader("Patents");
        ?>
        <div class="container">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>All Patents</h2>
                    <a href="/ip_patent_system/public/index.php?route=patent/create" class="btn btn-primary">+ New Patent Application</a>
                </div>
                
                <?php if (count($patents) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Application #</th>
                                <th>Title</th>
                                <th>Jurisdiction</th>
                                <th>Status</th>
                                <th>Filing Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patents as $p): ?>
                                <tr>
                                    <td><?php echo $p['patentID']; ?></td>
                                    <td><?php echo htmlspecialchars($p['applicationNumber']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($p['title'], 0, 40)); ?>...</td>
                                    <td><?php echo $p['jurisdiction']; ?></td>
                                    <td><span class="status status-<?php echo strtolower($p['status']); ?>"><?php echo $p['status']; ?></span></td>
                                    <td><?php echo $p['filingDate'] ? date('Y-m-d', strtotime($p['filingDate'])) : 'N/A'; ?></td>
                                    <td>
                                        <a href="/ip_patent_system/public/index.php?route=patent/view&id=<?php echo $p['patentID']; ?>">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No patents found. <a href="/ip_patent_system/public/index.php?route=patent/create">Create one</a></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $this->renderFooter();
    }
    
    private function showForm() {
        $db = Database::getInstance()->getConnection();
        
        // Get approved disclosures for dropdown
        $stmt = $db->query("SELECT disclosureID, title FROM inventionDisclosures WHERE status IN ('approved', 'submitted') ORDER BY created_at DESC");
        $disclosures = $stmt->fetchAll();
        
        $disclosureId = $_GET['disclosure_id'] ?? '';
        
        $this->renderHeader("New Patent Application");
        ?>
        <div class="container">
            <div class="card">
                <h2>File New Patent Application</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Application Number *</label>
                        <input type="text" name="applicationNumber" class="form-control" required placeholder="e.g., US2024000001">
                    </div>
                    
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Abstract</label>
                        <textarea name="abstract" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Jurisdiction *</label>
                            <select name="jurisdiction" class="form-control" required>
                                <option value="">Select Jurisdiction</option>
                                <option value="US">United States (USPTO)</option>
                                <option value="EPO">European Patent Office</option>
                                <option value="PCT">PCT International</option>
                                <option value="JP">Japan (JPO)</option>
                                <option value="CN">China (CNIPA)</option>
                                <option value="KR">Korea (KIPO)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="draft">Draft</option>
                                <option value="filed">Filed</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Priority Date</label>
                            <input type="date" name="priorityDate" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label>Filing Date</label>
                            <input type="date" name="filingDate" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Related Disclosure</label>
                        <select name="disclosureID" class="form-control">
                            <option value="">Select a disclosure</option>
                            <?php foreach ($disclosures as $d): ?>
                                <option value="<?php echo $d['disclosureID']; ?>" <?php echo ($disclosureId == $d['disclosureID']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($d['disclosureID'] . ' - ' . substr($d['title'], 0, 50)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Patent Application</button>
                    <a href="/ip_patent_system/public/index.php?route=patent" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        
        <style>
            .form-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
            }
            @media (max-width: 600px) {
                .form-row {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        <?php
        $this->renderFooter();
    }
    
    private function save() {
        $db = Database::getInstance()->getConnection();
        
        try {
            $stmt = $db->prepare("
                INSERT INTO patentApplications (
                    applicationNumber, title, abstract, jurisdiction, status, 
                    priorityDate, filingDate, disclosureID, createdBy, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $_POST['applicationNumber'],
                $_POST['title'],
                $_POST['abstract'] ?? '',
                $_POST['jurisdiction'],
                $_POST['status'] ?? 'draft',
                !empty($_POST['priorityDate']) ? $_POST['priorityDate'] : null,
                !empty($_POST['filingDate']) ? $_POST['filingDate'] : null,
                !empty($_POST['disclosureID']) ? $_POST['disclosureID'] : null,
                $_SESSION['user_id']
            ]);
            
            $id = $db->lastInsertId();
            header("Location: /ip_patent_system/public/index.php?route=patent/view&id=" . $id);
            exit();
        } catch (Exception $e) {
            echo "<div style='color:red; padding:20px;'>Error: " . $e->getMessage() . "</div>";
            $this->showForm();
        }
    }
    
    private function showDetails($id) {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            SELECT p.*, u.firstName, u.lastName, u.email, d.title as disclosure_title
            FROM patentApplications p
            LEFT JOIN users u ON p.createdBy = u.userID
            LEFT JOIN inventionDisclosures d ON p.disclosureID = d.disclosureID
            WHERE p.patentID = ?
        ");
        $stmt->execute([$id]);
        $patent = $stmt->fetch();
        
        if (!$patent) {
            echo "<div style='padding:20px'>Patent not found.</div>";
            return;
        }
        
        $this->renderHeader("Patent Details");
        ?>
        <div class="container">
            <div class="card">
                <h2><?php echo htmlspecialchars($patent['title']); ?></h2>
                
                <div class="info-row">
                    <div class="info-label">Application Number:</div>
                    <div class="info-value"><?php echo htmlspecialchars($patent['applicationNumber']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Status:</div>
                    <div class="info-value"><span class="status status-<?php echo strtolower($patent['status']); ?>"><?php echo $patent['status']; ?></span></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Jurisdiction:</div>
                    <div class="info-value"><?php echo $patent['jurisdiction']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Priority Date:</div>
                    <div class="info-value"><?php echo $patent['priorityDate'] ?: 'N/A'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Filing Date:</div>
                    <div class="info-value"><?php echo $patent['filingDate'] ?: 'N/A'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Grant Date:</div>
                    <div class="info-value"><?php echo $patent['grantDate'] ?: 'N/A'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Created By:</div>
                    <div class="info-value"><?php echo htmlspecialchars($patent['firstName'] . ' ' . $patent['lastName']); ?></div>
                </div>
                <?php if ($patent['abstract']): ?>
                <div class="info-row">
                    <div class="info-label">Abstract:</div>
                    <div class="info-value"><?php echo nl2br(htmlspecialchars($patent['abstract'])); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($patent['disclosure_title']): ?>
                <div class="info-row">
                    <div class="info-label">Related Disclosure:</div>
                    <div class="info-value">
                        <a href="/ip_patent_system/public/index.php?route=disclosure/view&id=<?php echo $patent['disclosureID']; ?>">
                            <?php echo htmlspecialchars($patent['disclosure_title']); ?>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h3>Status History</h3>
                <p>Use the buttons below to update the patent status.</p>
                <div style="margin-top: 15px;">
                    <a href="#" class="btn btn-secondary" onclick="updateStatus('filed')">Mark as Filed</a>
                    <a href="#" class="btn btn-secondary" onclick="updateStatus('pending')">Mark as Pending</a>
                    <a href="#" class="btn btn-secondary" onclick="updateStatus('examination')">Mark as Examination</a>
                    <a href="#" class="btn btn-success" onclick="updateStatus('granted')">Mark as Granted</a>
                </div>
            </div>
            
            <div class="card">
                <a href="/ip_patent_system/public/index.php?route=patent" class="btn btn-secondary">Back to List</a>
                <a href="/ip_patent_system/public/index.php?route=license/create&patent_id=<?php echo $patent['patentID']; ?>" class="btn btn-primary">Create License</a>
            </div>
        </div>
        
        <script>
        function updateStatus(status) {
            if(confirm('Change status to ' + status + '?')) {
                fetch('/ip_patent_system/public/index.php?route=patent/update_status', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'id=<?php echo $patent['patentID']; ?>&status=' + status
                }).then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    } else {
                        alert('Error updating status');
                    }
                });
            }
        }
        </script>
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
                .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
                .card { background: white; padding: 25px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .btn { display: inline-block; padding: 10px 20px; border-radius: 5px; text-decoration: none; margin-right: 10px; border: none; cursor: pointer; font-size: 14px; }
                .btn-primary { background: #667eea; color: white; }
                .btn-success { background: #10b981; color: white; }
                .btn-secondary { background: #6b7280; color: white; }
                .form-group { margin-bottom: 20px; }
                .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
                label { display: block; margin-bottom: 8px; font-weight: 500; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background: #f8f9fa; }
                .status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
                .status-draft { background: #e5e7eb; color: #374151; }
                .status-filed { background: #dbeafe; color: #1e40af; }
                .status-pending { background: #fef3c7; color: #92400e; }
                .status-examination { background: #ede9fe; color: #5b21b6; }
                .status-granted { background: #d1fae5; color: #065f46; }
                .status-rejected { background: #fee2e2; color: #991b1b; }
                .info-row { display: flex; padding: 10px 0; border-bottom: 1px solid #eee; }
                .info-label { width: 150px; font-weight: 600; color: #666; }
                .info-value { flex: 1; }
                .logout { float: right; color: #dc2626 !important; }
                h2 { margin-bottom: 20px; color: #333; }
                h3 { margin-bottom: 15px; color: #555; font-size: 18px; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="container">
                    <h1>📄 Patent Management</h1>
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></p>
                </div>
            </div>
            <div class="nav">
                <div class="container">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=patent">Patents</a>
                    <a href="/ip_patent_system/public/index.php?route=license">Licenses</a>
                    <a href="/ip_patent_system/public/index.php?route=auth/logout" class="logout">Logout</a>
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
        public function updateStatus() {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Not logged in']);
            return;
        }
        
        $id = $_POST['id'] ?? null;
        $status = $_POST['status'] ?? null;
        
        if (!$id || !$status) {
            echo json_encode(['success' => false, 'error' => 'Missing parameters']);
            return;
        }
        
        $db = Database::getInstance()->getConnection();
        
        try {
            $stmt = $db->prepare("UPDATE patentApplications SET status = ? WHERE patentID = ?");
            $stmt->execute([$status, $id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}


}
?>