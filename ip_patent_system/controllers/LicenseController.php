<?php
// controllers/LicenseController.php - Complete working version

if (!class_exists('LicenseController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

class LicenseController {
    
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
            SELECT l.*, p.applicationNumber, p.title as patent_title
            FROM licenseAgreements l
            LEFT JOIN patentApplications p ON l.patentID = p.patentID
            ORDER BY l.created_at DESC
        ");
        $stmt->execute();
        $licenses = $stmt->fetchAll();
        
        $this->renderHeader("Licenses");
        ?>
        <div class="container">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>All License Agreements</h2>
                    <a href="/ip_patent_system/public/index.php?route=license/create" class="btn btn-primary">+ New License</a>
                </div>
                
                <?php if (count($licenses) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Patent</th>
                                <th>Licensee</th>
                                <th>Type</th>
                                <th>Territory</th>
                                <th>Status</th>
                                <th>Start Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($licenses as $l): ?>
                                <tr>
                                    <td><?php echo $l['agreementID']; ?></td>
                                    <td><?php echo htmlspecialchars($l['applicationNumber'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(substr($l['licensee'], 0, 30)); ?></td>
                                    <td><?php echo $l['licenseType']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($l['territory'], 0, 20)); ?></td>
                                    <td><span class="status status-<?php echo strtolower($l['status']); ?>"><?php echo $l['status']; ?></span></td>
                                    <td><?php echo $l['startDate']; ?></td>
                                    <td>
                                        <a href="/ip_patent_system/public/index.php?route=license/view&id=<?php echo $l['agreementID']; ?>">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No license agreements found. <a href="/ip_patent_system/public/index.php?route=license/create">Create one</a></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $this->renderFooter();
    }
    
    private function showForm() {
        $db = Database::getInstance()->getConnection();
        
        // Get granted patents for dropdown
        $stmt = $db->query("SELECT patentID, applicationNumber, title FROM patentApplications WHERE status IN ('granted', 'allowed') ORDER BY created_at DESC");
        $patents = $stmt->fetchAll();
        
        $patentId = $_GET['patent_id'] ?? '';
        
        $this->renderHeader("New License Agreement");
        ?>
        <div class="container">
            <div class="card">
                <h2>Create New License Agreement</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Select Patent *</label>
                        <select name="patentID" class="form-control" required>
                            <option value="">Select a patent</option>
                            <?php foreach ($patents as $p): ?>
                                <option value="<?php echo $p['patentID']; ?>" <?php echo ($patentId == $p['patentID']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['applicationNumber'] . ' - ' . substr($p['title'], 0, 50)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Licensee Name *</label>
                        <input type="text" name="licensee" class="form-control" required placeholder="Company or individual name">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>License Type *</label>
                            <select name="licenseType" class="form-control" required>
                                <option value="exclusive">Exclusive</option>
                                <option value="non_exclusive">Non-Exclusive</option>
                                <option value="sole">Sole</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Territory *</label>
                            <input type="text" name="territory" class="form-control" required placeholder="e.g., Worldwide, North America, EU">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Start Date *</label>
                            <input type="date" name="startDate" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Expiration Date *</label>
                            <input type="date" name="expirationDate" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Royalty Rate (%)</label>
                            <input type="number" step="0.01" name="royaltyRate" class="form-control" placeholder="e.g., 5.00">
                        </div>
                        
                        <div class="form-group">
                            <label>Royalty Basis</label>
                            <select name="royaltyBasis" class="form-control">
                                <option value="net_sales">Net Sales</option>
                                <option value="gross_sales">Gross Sales</option>
                                <option value="per_unit">Per Unit</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="allowsSublicensing" value="1">
                            Allow Sublicensing
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label>Minimum Royalty (Annual)</label>
                        <input type="number" step="1000" name="minimumRoyalty" class="form-control" placeholder="e.g., 10000">
                    </div>
                    
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Create License</button>
                    <a href="/ip_patent_system/public/index.php?route=license" class="btn btn-secondary">Cancel</a>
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
                INSERT INTO licenseAgreements (
                    patentID, licensee, territory, licenseType, startDate, 
                    expirationDate, royaltyRate, royaltyBasis, status, 
                    allowsSublicensing, minimumRoyalty, notes, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $_POST['patentID'],
                $_POST['licensee'],
                $_POST['territory'],
                $_POST['licenseType'],
                $_POST['startDate'],
                $_POST['expirationDate'],
                !empty($_POST['royaltyRate']) ? $_POST['royaltyRate'] : null,
                $_POST['royaltyBasis'] ?? null,
                $_POST['status'] ?? 'active',
                isset($_POST['allowsSublicensing']) ? 1 : 0,
                !empty($_POST['minimumRoyalty']) ? $_POST['minimumRoyalty'] : null,
                $_POST['notes'] ?? null
            ]);
            
            $id = $db->lastInsertId();
            header("Location: /ip_patent_system/public/index.php?route=license/view&id=" . $id);
            exit();
        } catch (Exception $e) {
            echo "<div style='color:red; padding:20px;'>Error: " . $e->getMessage() . "</div>";
            $this->showForm();
        }
    }
    
    private function showDetails($id) {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            SELECT l.*, p.applicationNumber, p.title as patent_title, p.jurisdiction
            FROM licenseAgreements l
            LEFT JOIN patentApplications p ON l.patentID = p.patentID
            WHERE l.agreementID = ?
        ");
        $stmt->execute([$id]);
        $license = $stmt->fetch();
        
        if (!$license) {
            echo "<div style='padding:20px'>License agreement not found.</div>";
            return;
        }
        
        // Get payment records
        $stmt = $db->prepare("SELECT * FROM paymentRecords WHERE agreementID = ? ORDER BY paymentDate DESC");
        $stmt->execute([$id]);
        $payments = $stmt->fetchAll();
        
        // Calculate total royalties
        $totalRoyalties = 0;
        foreach ($payments as $p) {
            $totalRoyalties += $p['amount'];
        }
        
        $this->renderHeader("License Details");
        ?>
        <div class="container">
            <div class="card">
                <h2>License Agreement Details</h2>
                
                <div class="info-row">
                    <div class="info-label">Agreement ID:</div>
                    <div class="info-value"><?php echo $license['agreementID']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Patent:</div>
                    <div class="info-value">
                        <a href="/ip_patent_system/public/index.php?route=patent/view&id=<?php echo $license['patentID']; ?>">
                            <?php echo htmlspecialchars($license['applicationNumber'] . ' - ' . $license['patent_title']); ?>
                        </a>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Licensee:</div>
                    <div class="info-value"><?php echo htmlspecialchars($license['licensee']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">License Type:</div>
                    <div class="info-value"><?php echo ucfirst($license['licenseType']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Territory:</div>
                    <div class="info-value"><?php echo htmlspecialchars($license['territory']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Status:</div>
                    <div class="info-value"><span class="status status-<?php echo strtolower($license['status']); ?>"><?php echo $license['status']; ?></span></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Start Date:</div>
                    <div class="info-value"><?php echo $license['startDate']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Expiration Date:</div>
                    <div class="info-value"><?php echo $license['expirationDate']; ?></div>
                </div>
                <?php if ($license['royaltyRate']): ?>
                <div class="info-row">
                    <div class="info-label">Royalty Rate:</div>
                    <div class="info-value"><?php echo $license['royaltyRate']; ?>% of <?php echo str_replace('_', ' ', $license['royaltyBasis']); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($license['allowsSublicensing']): ?>
                <div class="info-row">
                    <div class="info-label">Sublicensing:</div>
                    <div class="info-value">✅ Allowed</div>
                </div>
                <?php endif; ?>
                <?php if ($license['minimumRoyalty']): ?>
                <div class="info-row">
                    <div class="info-label">Minimum Royalty:</div>
                    <div class="info-value">$<?php echo number_format($license['minimumRoyalty'], 2); ?> / year</div>
                </div>
                <?php endif; ?>
                <?php if ($license['notes']): ?>
                <div class="info-row">
                    <div class="info-label">Notes:</div>
                    <div class="info-value"><?php echo nl2br(htmlspecialchars($license['notes'])); ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h3>Royalty Payments</h3>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div><strong>Total Received:</strong> $<?php echo number_format($totalRoyalties, 2); ?></div>
                    <button class="btn btn-primary" onclick="showPaymentForm()">+ Record Payment</button>
                </div>
                
                <?php if (count($payments) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Transaction ID</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo $payment['paymentDate']; ?></td>
                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($payment['paymentMethod'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($payment['transactionID'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No payments recorded yet.</p>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <a href="/ip_patent_system/public/index.php?route=license" class="btn btn-secondary">Back to List</a>
                <button class="btn btn-primary" onclick="updateStatus('terminated')">Terminate License</button>
            </div>
        </div>
        
        <!-- Payment Modal -->
        <div id="paymentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
            <div style="background:white; max-width:500px; margin:50px auto; padding:30px; border-radius:10px;">
                <h3>Record Royalty Payment</h3>
                <form id="paymentForm">
                    <input type="hidden" name="agreementID" value="<?php echo $license['agreementID']; ?>">
                    <div class="form-group">
                        <label>Amount *</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Payment Date *</label>
                        <input type="date" name="paymentDate" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="paymentMethod" class="form-control">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="check">Check</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="crypto">Cryptocurrency</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Transaction ID</label>
                        <input type="text" name="transactionID" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Payment</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                </form>
            </div>
        </div>
        
        <script>
        function showPaymentForm() {
            document.getElementById('paymentModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }
        
        document.getElementById('paymentForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            const response = await fetch('/ip_patent_system/public/index.php?route=license/add_payment', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                alert('Payment recorded successfully!');
                location.reload();
            } else {
                alert('Error: ' + result.error);
            }
        });
        
        async function updateStatus(status) {
            if(confirm('Set license status to ' + status + '?')) {
                const response = await fetch('/ip_patent_system/public/index.php?route=license/update_status', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'id=<?php echo $license['agreementID']; ?>&status=' + status
                });
                const result = await response.json();
                if(result.success) {
                    location.reload();
                } else {
                    alert('Error updating status');
                }
            }
        }
        </script>
        <?php
        $this->renderFooter();
    }
    
    public function addPayment() {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Not logged in']);
            return;
        }
        
        $db = Database::getInstance()->getConnection();
        
        try {
            $stmt = $db->prepare("
                INSERT INTO paymentRecords (agreementID, amount, paymentDate, paymentMethod, transactionID, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['agreementID'],
                $_POST['amount'],
                $_POST['paymentDate'],
                $_POST['paymentMethod'] ?? null,
                $_POST['transactionID'] ?? null
            ]);
            
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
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
            $stmt = $db->prepare("UPDATE licenseAgreements SET status = ? WHERE agreementID = ?");
            $stmt->execute([$status, $id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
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
                .status-active { background: #d1fae5; color: #065f46; }
                .status-draft { background: #e5e7eb; color: #374151; }
                .status-terminated { background: #fee2e2; color: #991b1b; }
                .status-expired { background: #fef3c7; color: #92400e; }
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
                    <h1>📜 License Management</h1>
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
}

}
?>