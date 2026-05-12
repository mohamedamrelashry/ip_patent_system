<?php
// core/Controller.php

if (!class_exists('Controller')) {

class Controller {
    protected function renderView($view, $data = []) {
        extract($data);
        $viewPath = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (file_exists($viewPath)) {
            require_once $viewPath;
        } else {
            // If view doesn't exist, display inline HTML
            echo "<h1>" . htmlspecialchars($view) . "</h1>";
            echo "<pre>View not found: " . htmlspecialchars($viewPath) . "</pre>";
        }
    }
    
    protected function model($model) {
        $modelClass = $model;
        $modelPath = BASE_PATH . '/models/' . $model . '.php';
        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $modelClass();
        }
        die("Model not found: " . $modelPath);
    }
    
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    
    // Legacy method for compatibility
    protected function view($view, $data = []) {
        $this->renderView($view, $data);
    }
}

}
?>