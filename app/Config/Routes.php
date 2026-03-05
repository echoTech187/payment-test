<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

$routes->group('api', ['filter' => 'auth', 'namespace' => 'App\Controllers'], static function ($routes) {
    $routes->post('transactions', 'Api\Transactions::create');
    $routes->get('transactions/(:segment)', 'Api\Transactions::status/$1');
    $routes->post('payments', 'Api\Payments::process');
});
