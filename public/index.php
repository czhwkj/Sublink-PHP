<?php
/**
 * Sublink PHP - Application Entry Point
 *
 * A lightweight PHP platform for multi-protocol proxy subscription
 * aggregation, conversion, rule management and distribution
 */

// Set session save path before starting session
$sessionPath = __DIR__ . '/../temp/session';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
session_save_path($sessionPath);

// Start session for CSRF token
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load Composer autoloader
require __DIR__ . '/../vendor/autoload.php';

use Slim\Factory\AppFactory;
use Slim\Middleware\ErrorMiddleware;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

// Load configuration
$config = require __DIR__ . '/../src/Config/app.php';

// Create Slim application
$app = AppFactory::create();

// Add error middleware (enable in development)
$displayErrors = $config['debug'] ?? false;
$logErrors = true;
$logErrorDetails = true;
$app->addErrorMiddleware($displayErrors, $logErrors, $logErrorDetails);

// Add CORS middleware
$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
});

// Register routes
(require __DIR__ . '/../src/routes.php')($app);

// Run application
$app->run();
