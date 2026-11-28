<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = PHP_SAPI === 'cli-server'
    ? ''
    : (preg_replace('#/MVC/router\.php$#i', '', $scriptPath) ?: '');
if ($basePath !== '' && str_starts_with($requestPath, $basePath . '/')) {
    $requestPath = substr($requestPath, strlen($basePath));
}

if (preg_match('#^/MVC(?:/|$)#i', $requestPath)) {
    http_response_code(404);
    exit;
}

if (PHP_SAPI === 'cli-server' && $requestPath !== '/') {
    $routedPaths = '#^/(?:api/orders(?:/status)?/?|(?:index|products|product-detail|order-tracking|about|contact|auth|checkout|admin|home|shop)\.php)$#i';
    if (!preg_match($routedPaths, $requestPath)) {
        $documentRoot = realpath(dirname(__DIR__));
        $requestedFile = realpath(
            $documentRoot . DIRECTORY_SEPARATOR .
            ltrim(str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($requestPath)), DIRECTORY_SEPARATOR)
        );

        if (
            $requestedFile !== false &&
            str_starts_with($requestedFile, $documentRoot . DIRECTORY_SEPARATOR) &&
            is_file($requestedFile)
        ) {
            return false;
        }
    }
}

$route = $requestPath === '/'
    ? 'index'
    : (preg_match('#^/api/orders/status/?$#i', $requestPath)
        ? 'api-order-status'
        : (preg_match('#^/api/orders/?$#i', $requestPath)
            ? 'api-orders'
            : pathinfo(basename($requestPath), PATHINFO_FILENAME)));
if ($route === '' || $route === 'router') {
    $route = 'index';
}

require_once __DIR__ . '/controllers/FrontController.php';
(new FrontController())->dispatch($route);
