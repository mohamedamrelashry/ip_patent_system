<?php
// core/Controller.php - SIMPLE VERSION

if (!class_exists('Controller')) {

class Controller {
    
    // Simple view method that just displays HTML
    protected function render($view, $data = []) {
        extract($data);
        $viewPath = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (file_exists($viewPath)) {
            require_once $viewPath;
        }
    }
    
    protected function model($model) {
        $modelClass = $model;
        $modelPath = BASE_PATH . '/models/' . $model . '.php';
        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $modelClass();
        }
        return null;
    }
    
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}

}
?>