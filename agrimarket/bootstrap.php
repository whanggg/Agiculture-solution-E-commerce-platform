<?php

// Create logs directory if it doesn't exist
$logsDir = dirname(__DIR__) . '/logs';
if (!is_dir($logsDir)) {
    mkdir($logsDir, 0777, true);
}

// Manual autoloader for our application
spl_autoload_register(function ($class) {
    // Convert namespace to full file path
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/src/';

    // Check if the class uses the namespace prefix
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Convert namespace to path
    $file = $base_dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require_once $file;
        return;
    }

    // Try with case-insensitive search
    $dir = dirname($file);
    $basename = basename($file);
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $f) {
            if (strcasecmp($f, $basename) === 0) {
                require_once $dir . DIRECTORY_SEPARATOR . $f;
                return;
            }
        }
    }
});

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load configuration
require_once __DIR__ . '/config.php';

// Set error reporting in development
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Set default timezone
date_default_timezone_set('Asia/Manila');

// Initialize error handling
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $error = date('Y-m-d H:i:s') . " - Error ($errno): $errstr in $errfile on line $errline\n";
    error_log($error, 3, dirname(__DIR__) . '/logs/error.log');
    
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
        throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
    }
    
    return true;
}); 