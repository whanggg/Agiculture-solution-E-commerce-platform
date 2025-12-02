<?php

// Development mode
define('DEVELOPMENT_MODE', true);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'agrimarket');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application paths
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('VIEWS_PATH', APP_PATH . '/views');
define('UPLOADS_PATH', APP_PATH . '/public/uploads');

// URL paths
define('BASE_URL', 'http://localhost/agrimarket');
define('ASSETS_URL', BASE_URL . '/public/assets');
define('UPLOADS_URL', BASE_URL . '/public/uploads'); 