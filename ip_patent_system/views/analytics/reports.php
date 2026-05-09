<?php
// reports.php - Standalone reports page

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /ip_patent_system/public/index.php?route=auth/login');
    exit();
}

$db = new PDO("mysql:host=localhost;dbname=ip_patent_system", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Get patent statistics
$stmt = $db->query("SELECT status, COUNT(*) as count FROM patentApplications GROUP BY status");
$statusCounts = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Reports - IP Patent System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📊 Portfolio Reports</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Patent Status Summary</h2>
            <table>
                <tr><th>Status</th><th>Count</th></tr>
                <?php foreach ($statusCounts as $row): ?>
                <tr><td><?php echo $row['status']; ?></td><td><?php echo $row['count']; ?></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <div class="card">
            <a href="/ip_patent_system/public/index.php?route=dashboard" class="btn">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>