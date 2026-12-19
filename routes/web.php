<?php

/** @var \core\Router $router */

$router->get('/', [\app\controllers\HomeController::class, 'index']);
$router->get('/about', [\app\controllers\HomeController::class, 'about']);
$router->get('/contact', [\app\controllers\HomeController::class, 'contact']);

$router->get('/health', function ($req, $res) {
    $report = \core\Health::check();
    return $res->status($report['status'] === 'ok' ? 200 : 503)->json($report);
})->name('health');

$router->get('/docs', function () {
    return \core\OpenApi::renderUi();
})->name('docs');

$router->get('/docs/openapi.json', function ($req, $res) {
    return $res->status(200)->json(\core\OpenApi::generate());
})->name('docs.json');

// Authentication Routes (example)
// $router->get('/login', [\app\controllers\AuthController::class, 'login']);
// $router->post('/login', [\app\controllers\AuthController::class, 'login']);
// $router->get('/register', [\app\controllers\AuthController::class, 'register']);
// $router->post('/register', [\app\controllers\AuthController::class, 'register']);
// $router->get('/logout', [\app\controllers\AuthController::class, 'logout']);
