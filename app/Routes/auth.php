<?php
/** @var \App\Core\Router $router */

$router->get('/', function () {
    header('Location: ' . \App\Core\Env::get('APP_URL') . '/login');
    exit;
});

$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');