<?php
// controllers/AnnuityController.php - Complete Working Version

if (!class_exists('AnnuityController')) {

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

class AnnuityController {
    
    public function upcomingDeadlines() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        $db = Database::getInstance()->getConnection();
        
        // Get all upcoming deadlines
        $stmt = $db->prepare("
            SELECT d.*, p.applicationNumber, p.title, p.jurisdiction
            FROM deadlines d
            JOIN patentApplications p ON d.patentID = p.patentID
            WHERE d.dueDate >= CURDATE() AND d.status = 'pending'
            ORDER BY d.dueDate ASC
            LIMIT 100
        ");
        $stmt->execute();
        $deadlines = $stmt->fetchAll();
        
        // Get expired deadlines
        $stmt2 = $db->prepare("
            SELECT d.*, p.applicationNumber, p.title, p.jurisdiction
            FROM deadlines d
            JOIN patentApplications p ON d.patentID = p.patentID
            WHERE d.dueDate < CURDATE() AND d.status = 'pending'
            ORDER BY d.dueDate ASC
        ");
        $stmt2->execute();
        $expiredDeadlines = $stmt2->fetchAll();
        
        $this->renderHeader("Upcoming Deadlines");
        ?>
        <div class="container">
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($deadlines); ?></div>
                    <div class="stat-label">Upcoming Deadlines</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($expiredDeadlines); ?></div>
                    <div class="stat-label">Expired/Missed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $this->getTotalAnnuitiesDue(); ?></div>
                    <div class="stat-label">Annuities Due This Year</div>
                </div>
            </div>
            
            <!-- Expired Deadlines Alert -->
            <?php if (count($expiredDeadlines) > 0): ?>
                <div class="alert alert-danger">
                    <strong>⚠️ Attention!</strong> You have <?php echo count($expiredDeadlines); ?> expired/missed deadlines that require immediate attention.
                </div>
            <?php endif; ?>
            
            <!-- Upcoming Deadlines Card -->
            <div class="card">
                <h2>⏰ Upcoming Deadlines</h2>
                
                <?php if (count($deadlines) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Due Date</th>
                                <th>Days Left</th>
                                <th>Patent</th>
                                <th>Application #</th>
                                <th>Deadline Type</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deadlines as $deadline): 
                                $daysLeft = $this->getDaysLeft($deadline['dueDate']);
                                $urgencyClass = $this->getUrgencyClass($daysLeft);
                            ?>
                                <tr>
                                    <td><strong><?php echo date('Y-m-d', strtotime($deadline['dueDate'])); ?></strong></td>
                                    <td class="<?php echo $urgencyClass; ?>">
                                        <?php echo $daysLeft; ?> days
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($deadline['title'], 0, 40)); ?>...</td>
                                    <td><?php echo htmlspecialchars($deadline['applicationNumber']); ?></td>
                                    <td>
                                        <span class="badge badge-type"><?php echo str_replace('_', ' ', $deadline['deadlineType']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($deadline['description'] ?? 'No description'); ?></td>
                                    <td>
                                        <span class="status status-pending">Pending</span>
                                    </td>
                                    <td>
                                        <button onclick="markCompleted(<?php echo $deadline['deadlineID']; ?>)" class="btn btn-sm btn-success">Mark Complete</button>
                                        <a href="/ip_patent_system/public/index.php?route=patent/view&id=<?php echo $deadline['patentID']; ?>" class="btn btn-sm">View Patent</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <p>🎉 No upcoming deadlines! All caught up.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Expired Deadlines Card -->
            <?php if (count($expiredDeadlines) > 0): ?>
                <div class="card">
                    <h2>⚠️ Expired / Missed Deadlines</h2>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Patent</th>
                                <th>Application #</th>
                                <th>Deadline Type</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expiredDeadlines as $deadline): 
                                $daysOverdue = $this->getDaysOverdue($deadline['dueDate']);
                            ?>
                                <tr>
                                    <td style="color: red;"><?php echo date('Y-m-d', strtotime($deadline['dueDate'])); ?></td>
                                    <td style="color: red; font-weight: bold;"><?php echo $daysOverdue; ?> days overdue</td>
                                    <td><?php echo htmlspecialchars(substr($deadline['title'], 0, 40)); ?>...</td>
                                    <td><?php echo htmlspecialchars($deadline['applicationNumber']); ?></td>
                                    <td><span class="badge badge-expired"><?php echo str_replace('_', ' ', $deadline['deadlineType']); ?></span></td>
                                    <td>
                                        <a href="/ip_patent_system/public/index.php?route=patent/view&id=<?php echo $deadline['patentID']; ?>" class="btn btn-sm">View Patent</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <!-- Annuity Calendar View -->
            <div class="card">
                <h2>📅 Annuity Fee Calendar</h2>
                <p>Upcoming annuity/maintenance fee payments for the next 12 months:</p>
                <?php echo $this->getAnnuityCalendar(); ?>
            </div>
        </div>
        
        <script>
        function markCompleted(deadlineId) {
            if (confirm('Mark this deadline as completed?')) {
                fetch('/ip_patent_system/public/index.php?route=annuity/mark_completed', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'deadline_id=' + deadlineId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Deadline marked as completed!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error marking deadline as completed');
                });
            }
        }
        </script>
        <?php
        $this->renderFooter();
    }
    
    public function markCompleted() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Not logged in']);
            return;
        }
        
        $deadlineId = $_POST['deadline_id'] ?? null;
        
        if (!$deadlineId) {
            echo json_encode(['success' => false, 'error' => 'No deadline ID provided']);
            return;
        }
        
        $db = Database::getInstance()->getConnection();
        
        try {
            $stmt = $db->prepare("UPDATE deadlines SET status = 'completed', completedDate = CURDATE() WHERE deadlineID = ?");
            $stmt->execute([$deadlineId]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    public function payments() {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            header('Location: /ip_patent_system/public/index.php?route=auth/login');
            exit();
        }
        
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->query("
            SELECT pr.*, p.applicationNumber, p.title 
            FROM paymentRecords pr
            JOIN patentApplications p ON pr.patentID = p.patentID
            ORDER BY pr.paymentDate DESC
            LIMIT 100
        ");
        $payments = $stmt->fetchAll();
        
        $this->renderHeader("Payment History");
        ?>
        <div class="container">
            <div class="card">
                <h2>💰 Payment History</h2>
                
                <?php if (count($payments) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Patent</th>
                                <th>Application #</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Method</th>
                                <th>Transaction ID</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo $payment['paymentDate']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($payment['title'], 0, 40)); ?>...</td>
                                    <td><?php echo htmlspecialchars($payment['applicationNumber']); ?></td>
                                    <td><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                    <td><?php echo $payment['currency']; ?></td>
                                    <td><?php echo htmlspecialchars($payment['paymentMethod'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($payment['transactionID'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No payment records found.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $this->renderFooter();
    }
    
    private function getDaysLeft($dueDate) {
        $today = new DateTime();
        $due = new DateTime($dueDate);
        $interval = $today->diff($due);
        return $interval->days;
    }
    
    private function getDaysOverdue($dueDate) {
        $today = new DateTime();
        $due = new DateTime($dueDate);
        $interval = $due->diff($today);
        return $interval->days;
    }
    
    private function getUrgencyClass($daysLeft) {
        if ($daysLeft <= 7) return 'deadline-urgent';
        if ($daysLeft <= 30) return 'deadline-warning';
        return 'deadline-ok';
    }
    
    private function getTotalAnnuitiesDue() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("
            SELECT COUNT(*) as count 
            FROM deadlines 
            WHERE deadlineType = 'annuity' 
            AND YEAR(dueDate) = YEAR(CURDATE())
            AND status = 'pending'
        ");
        return $stmt->fetch()['count'];
    }
    
    private function getAnnuityCalendar() {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->query("
            SELECT MONTH(dueDate) as month, COUNT(*) as count
            FROM deadlines
            WHERE deadlineType = 'annuity'
            AND dueDate >= CURDATE()
            AND dueDate <= DATE_ADD(CURDATE(), INTERVAL 12 MONTH)
            AND status = 'pending'
            GROUP BY MONTH(dueDate)
            ORDER BY month
        ");
        $months = $stmt->fetchAll();
        
        $monthNames = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];
        
        $html = '<div class="calendar-grid">';
        for ($i = 1; $i <= 12; $i++) {
            $count = 0;
            foreach ($months as $month) {
                if ($month['month'] == $i) {
                    $count = $month['count'];
                    break;
                }
            }
            
            $hasDeadline = $count > 0;
            $class = $hasDeadline ? 'calendar-has-deadline' : 'calendar-empty';
            
            $html .= '<div class="calendar-item ' . $class . '">';
            $html .= '<div class="calendar-month">' . substr($monthNames[$i], 0, 3) . '</div>';
            if ($hasDeadline) {
                $html .= '<div class="calendar-count">' . $count . ' fee(s)</div>';
            } else {
                $html .= '<div class="calendar-count">No fees</div>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
        
        return $html;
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
                .btn-sm { padding: 5px 10px; font-size: 12px; }
                .btn-success { background: #10b981; color: white; }
                .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
                .stat-card { background: white; padding: 25px; border-radius: 10px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .stat-value { font-size: 36px; font-weight: bold; color: #667eea; }
                .data-table { width: 100%; border-collapse: collapse; }
                .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                .data-table th { background: #f8f9fa; }
                .status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                .status-pending { background: #fef3c7; color: #92400e; }
                .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 11px; }
                .badge-type { background: #dbeafe; color: #1e40af; }
                .badge-expired { background: #fee2e2; color: #991b1b; }
                .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
                .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
                .deadline-urgent { color: #dc2626; font-weight: bold; }
                .deadline-warning { color: #f59e0b; font-weight: bold; }
                .deadline-ok { color: #10b981; }
                .calendar-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-top: 20px; }
                .calendar-item { text-align: center; padding: 15px; border-radius: 8px; background: #f8f9fa; }
                .calendar-has-deadline { background: #dbeafe; border: 1px solid #667eea; }
                .calendar-empty { background: #f3f4f6; }
                .calendar-month { font-weight: bold; font-size: 16px; margin-bottom: 8px; }
                .calendar-count { font-size: 12px; color: #666; }
                .empty-state { text-align: center; padding: 40px; color: #666; }
                .logout { float: right; color: #dc2626 !important; }
                h2 { margin-bottom: 20px; color: #333; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="container">
                    <h1>⏰ Deadline Manager</h1>
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></p>
                </div>
            </div>
            <div class="nav">
                <div class="container">
                    <a href="/ip_patent_system/public/index.php?route=dashboard">🏠 Dashboard</a>
                    <a href="/ip_patent_system/public/index.php?route=disclosure">📝 Disclosures</a>
                    <a href="/ip_patent_system/public/index.php?route=patent">📄 Patents</a>
                    <a href="/ip_patent_system/public/index.php?route=license">📜 Licenses</a>
                    <a href="/ip_patent_system/public/index.php?route=annuity/deadlines" style="color: #667eea;">⏰ Deadlines</a>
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