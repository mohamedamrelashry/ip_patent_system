<?php
// core/View.php

class View {
    public static function render($view, $data = []) {
        extract($data);
        $viewPath = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        
        if (file_exists($viewPath)) {
            ob_start();
            require_once $viewPath;
            return ob_get_clean();
        }
        return "View not found: " . $view;
    }
    
    public static function include($partial, $data = []) {
        extract($data);
        $partialPath = BASE_PATH . '/views/partials/' . $partial . '.php';
        if (file_exists($partialPath)) {
            require_once $partialPath;
        }
    }
}
?>