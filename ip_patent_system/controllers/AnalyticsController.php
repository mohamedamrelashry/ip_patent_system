<?php
// controllers/AnalyticsController.php - COMPLETELY FIXED VERSION

if (!class_exists('AnalyticsController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

class AnalyticsController {
    
    public function dashboard() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        $db = Database::getInstance()->getConnection();
        $userId = $_SESSION['user_id'];
        $userRoles = $_SESSION['roles'] ?? [];
        
        // Get statistics based on role
        $stats = $this->getRoleBasedStats($db, $userId, $userRoles);
        
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Dashboard - IP Patent System</title>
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
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
                    display: inline-block;
                }
                .nav-links a:hover {
                    background: #f0f0f0;
                    border-radius: 5px;
                }
                .role-badge {
                    background: rgba(255,255,255,0.2);
                    padding: 5px 10px;
                    border-radius: 20px;
                    font-size: 12px;
                }
                .container {
                    max-width: 1200px;
                    margin: 0 auto;
                    padding: 0 20px;
                }
                .stats-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                    gap: 20px;
                    margin-bottom: 30px;
                }
                .stat-card {
                    background: white;
                    padding: 25px;
                    border-radius: 10px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                    text-align: center;
                }
                .stat-value {
                    font-size: 36px;
                    font-weight: bold;
                    color: #667eea;
                }
                .stat-label {
                    color: #666;
                    margin-top: 10px;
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
                    margin-bottom: 10px;
                }
                .btn-success {
                    background: #10b981;
                }
                .logout {
                    color: #dc2626 !important;
                    float: right;
                }
                .welcome {
                    font-size: 24px;
                    margin-bottom: 10px;
                }
                .role-section {
                    border-left: 4px solid #667eea;
                    padding-left: 15px;
                    margin: 20px 0;
                }
                @media (max-width: 768px) {
                    .stats-grid {
                        grid-template-columns: 1fr;
                    }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="header-content">
                    <div>
                        <h1>🔐 IP Patent Tracking System</h1>
                        <p class="welcome">Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['username']); ?></strong>!</p>
                    </div>
                    <div class="role-badge">
                        Roles: <?php echo implode(', ', $_SESSION['roles'] ?? ['No role']); ?>
                    </div>
                </div>
            </div>
            
            <div class="nav">
                <div class="nav-links">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <?php if (in_array('Inventor', $userRoles)): ?>
                        <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Disclosures</a>
                    <?php endif; ?>
                    <?php if (in_array('Patent Attorney', $userRoles) || in_array('IP Manager', $userRoles) || in_array('Admin', $userRoles)): ?>
                        <a href="/ip_patent_system/public/index.php?route=patent">📄 Patents</a>
                    <?php endif; ?>
                    <?php if (in_array('IP Manager', $userRoles) || in_array('Admin', $userRoles)): ?>
                        <a href="/ip_patent_system/public/index.php?route=license">📜 Licenses</a>
                    <?php endif; ?>
                    <?php if (in_array('Admin', $userRoles)): ?>
                        <a href="/ip_patent_system/public/index.php?route=admin/users">👥 Admin</a>
                    <?php endif; ?>
                    <a href="/ip_patent_system/public/index.php?route=auth/logout" class="logout">🚪 Logout</a>
                </div>
            </div>
            
            <div class="container">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_patents']; ?></div>
                        <div class="stat-label">Total Patents</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['my_disclosures']; ?></div>
                        <div class="stat-label">My Disclosures</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['pending_tasks']; ?></div>
                        <div class="stat-label">Pending Tasks</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['deadlines']; ?></div>
                        <div class="stat-label">Upcoming Deadlines</div>
                    </div>
                </div>
                
                <!-- Role-Specific Quick Actions -->
                <div class="card">
                    <h2>Quick Actions</h2>
                    
                    <?php if (in_array('Inventor', $userRoles)): ?>
                        <div class="role-section">
                            <strong>🔬 Inventor Actions:</strong><br>
                            <a href="/ip_patent_system/public/index.php?route=disclosure/create" class="btn">📝 Submit Invention Disclosure</a>
                            <a href="/ip_patent_system/public/index.php?route=disclosure" class="btn">📋 View My Disclosures</a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (in_array('Patent Attorney', $userRoles)): ?>
                        <div class="role-section">
                            <strong>⚖️ Patent Attorney Actions:</strong><br>
                            <a href="/ip_patent_system/public/index.php?route=patent/create" class="btn">📄 File Patent Application</a>
                            <a href="/ip_patent_system/public/index.php?route=patent" class="btn">🔍 Review Patents</a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (in_array('IP Manager', $userRoles)): ?>
                        <div class="role-section">
                            <strong>📊 IP Manager Actions:</strong><br>
                            <a href="/ip_patent_system/public/index.php?route=license/create" class="btn">📜 Create License</a>
                            <a href="/ip_patent_system/public/index.php?route=annuity/deadlines" class="btn">⏰ View Deadlines</a>
                            <a href="/ip_patent_system/public/index.php?route=analytics/report" class="btn">📈 Generate Reports</a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (in_array('Admin', $userRoles)): ?>
                        <div class="role-section">
                            <strong>👑 Admin Actions:</strong><br>
                            <a href="/ip_patent_system/public/index.php?route=admin/users" class="btn">👥 Manage Users</a>
                            <a href="/ip_patent_system/public/index.php?route=admin/audit" class="btn">📜 View Audit Trail</a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Role Information Card -->
                <div class="card">
                    <h2>Your Role & Permissions</h2>
                    <table style="width:100%">
                        <tr><th>Role</th><th>What You Can Do</th></tr>
                        <?php foreach ($userRoles as $role): ?>
                            <tr>
                                <td><strong><?php echo $role; ?></strong></td>
                                <td>
                                    <?php 
                                    $permissions = [
                                        'Inventor' => 'Submit invention disclosures, upload evidence, track your patents',
                                        'Patent Attorney' => 'File patent applications, respond to office actions, manage prosecution',
                                        'IP Manager' => 'Manage all patents, create licenses, track deadlines, view analytics',
                                        'Admin' => 'Full system access, manage users, view audit trails'
                                    ];
                                    echo $permissions[$role] ?? 'View and manage assigned tasks';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
    
    private function getRoleBasedStats($db, $userId, $userRoles) {
        $stats = [
            'total_patents' => 0,
            'my_disclosures' => 0,
            'pending_tasks' => 0,
            'deadlines' => 0
        ];
        
        // Total patents
        $stmt = $db->query("SELECT COUNT(*) FROM patentApplications");
        $stats['total_patents'] = $stmt->fetchColumn();
        
        // My disclosures
        $stmt = $db->prepare("SELECT COUNT(*) FROM inventionDisclosures WHERE submittedBy = ?");
        $stmt->execute([$userId]);
        $stats['my_disclosures'] = $stmt->fetchColumn();
        
        // Pending tasks based on role
        if (in_array('IP Manager', $userRoles) || in_array('Admin', $userRoles)) {
            $stmt = $db->query("SELECT COUNT(*) FROM inventionDisclosures WHERE status = 'submitted'");
            $stats['pending_tasks'] = $stmt->fetchColumn();
        } elseif (in_array('Patent Attorney', $userRoles)) {
            $stmt = $db->query("SELECT COUNT(*) FROM patentApplications WHERE status = 'pending'");
            $stats['pending_tasks'] = $stmt->fetchColumn();
        } else {
            $stmt = $db->prepare("SELECT COUNT(*) FROM inventionDisclosures WHERE submittedBy = ? AND status != 'approved'");
            $stmt->execute([$userId]);
            $stats['pending_tasks'] = $stmt->fetchColumn();
        }
        
        // Deadlines
        $stmt = $db->query("SELECT COUNT(*) FROM deadlines WHERE dueDate >= CURDATE() AND status = 'pending'");
        $stats['deadlines'] = $stmt->fetchColumn();
        
        return $stats;
    }
    
    public function customReport() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        $db = Database::getInstance()->getConnection();
        
        // Handle report generation
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $reportType = $_POST['report_type'] ?? 'patents';
            $format = $_POST['format'] ?? 'html';
            
            // Get data as ARRAY, not HTML
            if ($reportType == 'patents') {
                $data = $this->getPatentDataArray($db);
            } elseif ($reportType == 'disclosures') {
                $data = $this->getDisclosureDataArray($db);
            } elseif ($reportType == 'licenses') {
                $data = $this->getLicenseDataArray($db);
            } elseif ($reportType == 'deadlines') {
                $data = $this->getDeadlineDataArray($db);
            } else {
                $data = $this->getPatentDataArray($db);
            }
            
            if ($format == 'csv') {
                $this->exportCSV($data, $reportType);
                return;
            } else {
                // For HTML display, convert array to HTML table
                $reportData = $this->convertArrayToHtmlTable($data, $reportType);
                $currentReportType = $reportType;
            }
        }
        
        $this->renderReportHeader("Portfolio Reports");
        ?>
        <div class="container">
            <div class="card">
                <h2>📊 Generate Custom Report</h2>
                
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Report Type:</label>
                            <select name="report_type" class="form-control" required onchange="updateReportDescription(this.value)">
                                <option value="patents">📄 Patent Portfolio Report</option>
                                <option value="disclosures">📝 Invention Disclosures Report</option>
                                <option value="licenses">📜 License Agreements Report</option>
                                <option value="deadlines">⏰ Deadlines & Annuities Report</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Format:</label>
                            <select name="format" class="form-control">
                                <option value="html">📱 View in Browser</option>
                                <option value="csv">📥 Download CSV</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Generate Report</button>
                </form>
            </div>
            
            <div id="reportDescription" class="card" style="background: #f8f9fa;">
                <p>Select a report type above to view portfolio analytics and statistics.</p>
            </div>
            
            <?php if (isset($reportData)): ?>
                <div class="card">
                    <h2><?php echo ucfirst($currentReportType); ?> Report</h2>
                    <div class="report-actions" style="margin-bottom: 20px;">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="report_type" value="<?php echo $currentReportType; ?>">
                            <input type="hidden" name="format" value="csv">
                            <button type="submit" class="btn btn-success">📥 Download CSV</button>
                        </form>
                    </div>
                    <?php echo $reportData; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <script>
        function updateReportDescription(type) {
            const descDiv = document.getElementById('reportDescription');
            const descriptions = {
                'patents': '📄 <strong>Patent Portfolio Report</strong><br>Shows all patents, their status, jurisdictions, filing dates, and expiration dates.',
                'disclosures': '📝 <strong>Invention Disclosures Report</strong><br>Lists all invention disclosures with status, inventors, submission dates, and review status.',
                'licenses': '📜 <strong>License Agreements Report</strong><br>Displays all active licenses, licensees, royalty rates, territories, and payment history.',
                'deadlines': '⏰ <strong>Deadlines & Annuities Report</strong><br>Shows upcoming deadlines, annuity fees due, and maintenance payment schedules.'
            };
            descDiv.innerHTML = descriptions[type] || 'Select a report type to view portfolio analytics and statistics.';
        }
        </script>
        <?php
        $this->renderFooter();
    }
    
    // Get Patent Data as ARRAY (not HTML)
    private function getPatentDataArray($db) {
        $stmt = $db->query("
            SELECT 
                p.patentID,
                p.applicationNumber,
                p.title,
                p.jurisdiction,
                p.status,
                p.filingDate,
                p.grantDate,
                p.expirationDate,
                u.username as created_by,
                (SELECT COUNT(*) FROM claims WHERE patentID = p.patentID) as claim_count,
                (SELECT COUNT(*) FROM licenseAgreements WHERE patentID = p.patentID) as license_count
            FROM patentApplications p
            LEFT JOIN users u ON p.createdBy = u.userID
            ORDER BY p.filingDate DESC
        ");
        return $stmt->fetchAll();
    }
    
    // Get Disclosure Data as ARRAY (not HTML)
    private function getDisclosureDataArray($db) {
        $stmt = $db->query("
            SELECT 
                d.disclosureID,
                d.title,
                d.description,
                d.status,
                d.created_at,
                d.submittedAt,
                d.reviewedAt,
                u.username as submitted_by,
                u.firstName,
                u.lastName,
                (SELECT COUNT(*) FROM disclosureContributions WHERE disclosureID = d.disclosureID) as inventor_count
            FROM inventionDisclosures d
            LEFT JOIN users u ON d.submittedBy = u.userID
            ORDER BY d.created_at DESC
        ");
        return $stmt->fetchAll();
    }
    
    // Get License Data as ARRAY (not HTML)
    private function getLicenseDataArray($db) {
        $stmt = $db->query("
            SELECT 
                l.agreementID,
                l.patentID,
                p.applicationNumber,
                p.title as patent_title,
                l.licensee,
                l.licenseType,
                l.territory,
                l.status,
                l.startDate,
                l.expirationDate,
                l.royaltyRate,
                l.royaltyBasis,
                COALESCE((SELECT SUM(amount) FROM paymentRecords WHERE agreementID = l.agreementID), 0) as total_payments
            FROM licenseAgreements l
            LEFT JOIN patentApplications p ON l.patentID = p.patentID
            ORDER BY l.created_at DESC
        ");
        return $stmt->fetchAll();
    }
    
    // Get Deadline Data as ARRAY (not HTML)
    private function getDeadlineDataArray($db) {
        $stmt = $db->query("
            SELECT 
                d.deadlineID,
                d.patentID,
                p.applicationNumber,
                p.title as patent_title,
                d.deadlineType,
                d.dueDate,
                d.description,
                d.status,
                DATEDIFF(d.dueDate, CURDATE()) as days_left
            FROM deadlines d
            JOIN patentApplications p ON d.patentID = p.patentID
            WHERE d.status = 'pending'
            ORDER BY d.dueDate ASC
            LIMIT 100
        ");
        return $stmt->fetchAll();
    }
    
    // Convert Array to HTML Table
    private function convertArrayToHtmlTable($data, $reportType) {
        if (empty($data)) {
            return '<p>No data found for this report.</p>';
        }
        
        $html = '<div class="stats-summary" style="margin-bottom: 20px;">';
        $html .= '<div class="summary-card">Total Records: <strong>' . count($data) . '</strong></div>';
        $html .= '</div>';
        
        $html .= '<table class="data-table">
            <thead>
                <tr>';
        
        // Add headers based on report type
        if ($reportType == 'patents') {
            $html .= '<th>ID</th><th>Application #</th><th>Title</th><th>Jurisdiction</th><th>Status</th><th>Filing Date</th><th>Claims</th><th>Licenses</th>';
        } elseif ($reportType == 'disclosures') {
            $html .= '<th>ID</th><th>Title</th><th>Submitted By</th><th>Status</th><th>Submission Date</th><th>Inventors</th>';
        } elseif ($reportType == 'licenses') {
            $html .= '<th>ID</th><th>Patent</th><th>Licensee</th><th>Type</th><th>Territory</th><th>Status</th><th>Royalty Rate</th><th>Total Payments</th>';
        } elseif ($reportType == 'deadlines') {
            $html .= '<th>Due Date</th><th>Days Left</th><th>Patent</th><th>Type</th><th>Description</th><th>Status</th>';
        }
        
        $html .= '</tr></thead><tbody>';
        
        foreach ($data as $row) {
            $html .= '<tr>';
            
            if ($reportType == 'patents') {
                $html .= '<td>' . ($row['patentID'] ?? '') . '</td>';
                $html .= '<td>' . htmlspecialchars($row['applicationNumber'] ?? '') . '</td>';
                $html .= '<td>' . htmlspecialchars(substr($row['title'] ?? '', 0, 50)) . '...<table>';
                $html .= '<td>' . ($row['jurisdiction'] ?? '') . '</td>';
                $html .= '<td><span class="status status-' . strtolower($row['status'] ?? '') . '">' . ($row['status'] ?? '') . '</span></td>';
                $html .= '<td>' . ($row['filingDate'] ?? 'N/A') . '</td>';
                $html .= '<td>' . ($row['claim_count'] ?? 0) . '</td>';
                $html .= '<td>' . ($row['license_count'] ?? 0) . '</td>';
            } 
            elseif ($reportType == 'disclosures') {
                $html .= '<td>' . ($row['disclosureID'] ?? '') . '</td>';
                $html .= '<td>' . htmlspecialchars(substr($row['title'] ?? '', 0, 50)) . '...</td>';
                $html .= '<td>' . htmlspecialchars($row['submitted_by'] ?? '') . '</td>';
                $html .= '<td><span class="status status-' . strtolower($row['status'] ?? '') . '">' . ($row['status'] ?? '') . '</span></td>';
                $html .= '<td>' . date('Y-m-d', strtotime($row['created_at'] ?? 'now')) . '</td>';
                $html .= '<td>' . ($row['inventor_count'] ?? 0) . '</td>';
            }
            elseif ($reportType == 'licenses') {
                $html .= '<td>' . ($row['agreementID'] ?? '') . '</td>';
                $html .= '<td>' . htmlspecialchars($row['applicationNumber'] ?? '') . '</td>';
                $html .= '<td>' . htmlspecialchars(substr($row['licensee'] ?? '', 0, 30)) . '</td>';
                $html .= '<td>' . ($row['licenseType'] ?? '') . '</td>';
                $html .= '<td>' . ($row['territory'] ?? '') . '</td>';
                $html .= '<td><span class="status status-' . strtolower($row['status'] ?? '') . '">' . ($row['status'] ?? '') . '</span></td>';
                $html .= '<td>' . ($row['royaltyRate'] ?? 'N/A') . '%' . ($row['royaltyBasis'] ? ' of ' . str_replace('_', ' ', $row['royaltyBasis']) : '') . '</td>';
                $html .= '<td>$' . number_format($row['total_payments'] ?? 0, 2) . '</td>';
            }
            elseif ($reportType == 'deadlines') {
                $daysLeft = $row['days_left'] ?? 0;
                $urgencyClass = $daysLeft <= 7 ? 'deadline-urgent' : ($daysLeft <= 30 ? 'deadline-warning' : '');
                $html .= '<td><strong>' . ($row['dueDate'] ?? '') . '</strong></td>';
                $html .= '<td class="' . $urgencyClass . '">' . $daysLeft . ' days</td>';
                $html .= '<td>' . htmlspecialchars($row['applicationNumber'] ?? '') . '</td>';
                $html .= '<td>' . str_replace('_', ' ', $row['deadlineType'] ?? '') . '</td>';
                $html .= '<td>' . htmlspecialchars($row['description'] ?? '') . '</td>';
                $html .= '<td><span class="status status-pending">' . ($row['status'] ?? 'pending') . '</span></td>';
            }
            
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        
        return $html;
    }
    
    private function exportCSV($data, $reportType) {
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $reportType . '_report_' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Create output stream
        $output = fopen('php://output', 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fputs($output, "\xEF\xBB\xBF");
        
        // Add report header
        fputcsv($output, ['IP Patent System - Report']);
        fputcsv($output, ['Report Type: ' . ucfirst($reportType)]);
        fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
        fputcsv($output, []); // Empty line
        
        // Write data based on report type
        if ($reportType == 'patents') {
            fputcsv($output, ['Patent ID', 'Application #', 'Title', 'Jurisdiction', 'Status', 'Filing Date', 'Grant Date', 'Expiration Date', 'Claims Count', 'License Count']);
            
            foreach ($data as $row) {
                fputcsv($output, [
                    $row['patentID'] ?? '',
                    $row['applicationNumber'] ?? '',
                    $row['title'] ?? '',
                    $row['jurisdiction'] ?? '',
                    $row['status'] ?? '',
                    $row['filingDate'] ?? '',
                    $row['grantDate'] ?? '',
                    $row['expirationDate'] ?? '',
                    $row['claim_count'] ?? 0,
                    $row['license_count'] ?? 0
                ]);
            }
        } 
        elseif ($reportType == 'disclosures') {
            fputcsv($output, ['Disclosure ID', 'Title', 'Submitted By', 'Status', 'Submission Date', 'Review Date', 'Inventor Count']);
            
            foreach ($data as $row) {
                fputcsv($output, [
                    $row['disclosureID'] ?? '',
                    $row['title'] ?? '',
                    $row['submitted_by'] ?? '',
                    $row['status'] ?? '',
                    $row['created_at'] ?? '',
                    $row['reviewedAt'] ?? '',
                    $row['inventor_count'] ?? 0
                ]);
            }
        } 
        elseif ($reportType == 'licenses') {
            fputcsv($output, ['License ID', 'Patent #', 'Patent Title', 'Licensee', 'License Type', 'Territory', 'Status', 'Start Date', 'Expiration Date', 'Royalty Rate', 'Royalty Basis', 'Total Payments']);
            
            foreach ($data as $row) {
                fputcsv($output, [
                    $row['agreementID'] ?? '',
                    $row['applicationNumber'] ?? '',
                    $row['patent_title'] ?? '',
                    $row['licensee'] ?? '',
                    $row['licenseType'] ?? '',
                    $row['territory'] ?? '',
                    $row['status'] ?? '',
                    $row['startDate'] ?? '',
                    $row['expirationDate'] ?? '',
                    ($row['royaltyRate'] ?? '') . '%',
                    str_replace('_', ' ', $row['royaltyBasis'] ?? ''),
                    '$' . number_format($row['total_payments'] ?? 0, 2)
                ]);
            }
        } 
        elseif ($reportType == 'deadlines') {
            fputcsv($output, ['Deadline ID', 'Patent #', 'Patent Title', 'Due Date', 'Days Left', 'Type', 'Description', 'Status']);
            
            foreach ($data as $row) {
                $daysLeft = $row['days_left'] ?? 0;
                fputcsv($output, [
                    $row['deadlineID'] ?? '',
                    $row['applicationNumber'] ?? '',
                    $row['patent_title'] ?? '',
                    $row['dueDate'] ?? '',
                    $daysLeft . ' days',
                    str_replace('_', ' ', $row['deadlineType'] ?? ''),
                    $row['description'] ?? '',
                    $row['status'] ?? ''
                ]);
            }
        }
        
        // Add summary row
        fputcsv($output, []);
        fputcsv($output, ['Total Records: ' . count($data)]);
        fputcsv($output, ['Report generated by IP Patent System on ' . date('Y-m-d H:i:s')]);
        
        fclose($output);
        exit();
    }
    
    private function renderReportHeader($title) {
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
                .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; font-size: 14px; }
                .btn-primary { background: #667eea; }
                .btn-success { background: #10b981; }
                .form-group { margin-bottom: 20px; }
                .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
                .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
                .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                .data-table th { background: #f8f9fa; font-weight: 600; }
                .status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                .status-granted { background: #d1fae5; color: #065f46; }
                .status-pending { background: #fef3c7; color: #92400e; }
                .status-draft { background: #e5e7eb; color: #374151; }
                .status-active { background: #d1fae5; color: #065f46; }
                .status-approved { background: #d1fae5; color: #065f46; }
                .status-submitted { background: #dbeafe; color: #1e40af; }
                .deadline-urgent { color: #dc2626; font-weight: bold; }
                .deadline-warning { color: #f59e0b; font-weight: bold; }
                .stats-summary { display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; }
                .summary-card { background: #f0f0f0; padding: 15px 25px; border-radius: 8px; }
                .logout { float: right; color: #dc2626 !important; }
                h2 { margin-bottom: 20px; color: #333; }
                .report-actions { margin-bottom: 20px; }
                @media (max-width: 768px) {
                    .form-row { grid-template-columns: 1fr; }
                    .stats-summary { flex-direction: column; }
                    .data-table { display: block; overflow-x: auto; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="container">
                    <h1>📊 Portfolio Analytics & Reports</h1>
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></p>
                </div>
            </div>
            <div class="nav">
                <div class="container">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=patent">📄 Patents</a>
                    <a href="/ip_patent_system/public/index.php?route=license">📜 Licenses</a>
                    <a href="/ip_patent_system/public/index.php?route=annuity/deadlines">⏰ Deadlines</a>
                    <a href="/ip_patent_system/public/index.php?route=analytics/report" style="color: #667eea;">📊 Reports</a>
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