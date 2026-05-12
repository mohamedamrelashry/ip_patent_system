<?php
// public/index.php - COMPLETE VERSION

error_reporting(E_ALL);
ini_set('display_errors', 1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';

$route = $_GET['route'] ?? 'auth/login';
$id = $_GET['id'] ?? null;

// Debug - uncomment to see what route is being requested
// echo "Route requested: " . $route . "<br>";

// Complete route definitions - MAKE SURE analytics/report IS HERE
$routes = [
    // Auth routes
    'auth/login' => ['AuthController', 'login'],
    'auth/logout' => ['AuthController', 'logout'],
    'auth/register' => ['AuthController', 'register'],
    
    // Dashboard
    'dashboard' => ['AnalyticsController', 'dashboard'],
    
    // Disclosure routes
    'disclosure' => ['DisclosureController', 'index'],
    'disclosure/create' => ['DisclosureController', 'create'],
    'disclosure/view' => ['DisclosureController', 'view'],
    
    // Patent routes
    'patent' => ['PatentController', 'index'],
    'patent/create' => ['PatentController', 'create'],
    'patent/view' => ['PatentController', 'view'],
    'patent/update_status' => ['PatentController', 'updateStatus'],
    
    // License routes
    'license' => ['LicenseController', 'index'],
    'license/create' => ['LicenseController', 'create'],
    'license/view' => ['LicenseController', 'view'],
    'license/add_payment' => ['LicenseController', 'addPayment'],
    'license/update_status' => ['LicenseController', 'updateStatus'],
    
    // Annuity routes
    'annuity/deadlines' => ['AnnuityController', 'upcomingDeadlines'],
    'annuity/mark_completed' => ['AnnuityController', 'markCompleted'],
    'annuity/payments' => ['AnnuityController', 'payments'],
    
    // ============================================
    // ANALYTICS ROUTES - MAKE SURE THESE EXIST
    // ============================================
    'analytics/report' => ['AnalyticsController', 'customReport'],
    'analytics/strength' => ['AnalyticsController', 'strengthScore'],
    'analytics/valuation' => ['AnalyticsController', 'portfolioValuation'],
    'analytics/gap' => ['AnalyticsController', 'gapAnalysis'],
    
    // Admin routes
    'admin/users' => ['AdminController', 'manageUsers'],
    'admin/audit' => ['AdminController', 'auditTrail'],
    'admin/roles' => ['AdminController', 'manageRoles'],
    'admin/integrity' => ['AdminController', 'integrityCheck'],
];

// Check if route exists - CASE SENSITIVE CHECK
if (isset($routes[$route])) {
    $controllerName = $routes[$route][0];
    $methodName = $routes[$route][1];
    
    $file = BASE_PATH . "/controllers/{$controllerName}.php";
    
    if (file_exists($file)) {
        require_once $file;
        
        if (!class_exists($controllerName)) {
            require_once $file;
        }
        
        if (class_exists($controllerName)) {
            $controller = new $controllerName();
            
            if ($id !== null && method_exists($controller, $methodName)) {
                $controller->$methodName($id);
            } elseif (method_exists($controller, $methodName)) {
                $controller->$methodName();
            } else {
                echo "Method not found: " . $methodName . " in " . $controllerName;
            }
        } else {
            echo "Class not found: " . $controllerName . " in " . $file;
        }
    } else {
        echo "Controller not found: " . $file;
    }
} else {
    // Route not found - show all available routes for debugging
    echo "<h1>404 - Page Not Found</h1>";
    echo "<p>Route '<strong>" . htmlspecialchars($route) . "</strong>' not found.</p>";
    
    // Debug - show available routes (remove in production)
    echo "<h2>Available Routes:</h2>";
    echo "<ul>";
    foreach ($routes as $key => $value) {
        echo "<li>" . $key . " → " . $value[0] . "::" . $value[1] . "</li>";
    }
    echo "</ul>";
    
    echo "<p><a href='/ip_patent_system/public/index.php?route=dashboard'>Go to Dashboard</a></p>";
}
?>