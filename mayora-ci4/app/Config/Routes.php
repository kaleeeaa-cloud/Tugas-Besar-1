<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->post('auth/login', 'Auth::login');
$routes->get('auth/me', 'Auth::me');
$routes->post('auth/logout', 'Auth::logout');

$routes->group('api', ['filter' => 'auth'], static function ($routes) {
    $routes->get('state', 'Api::state');
    $routes->get('users', 'User::index', ['filter' => 'auth:super_admin']);
    $routes->post('users', 'User::create', ['filter' => 'auth:super_admin']);
    $routes->put('users/(:num)', 'User::update/$1', ['filter' => 'auth:super_admin']);
    $routes->put('users/(:num)/password', 'User::updatePassword/$1', ['filter' => 'auth:super_admin']);
    $routes->delete('users/(:num)', 'User::delete/$1', ['filter' => 'auth:super_admin']);
    $routes->post('master/(:segment)', 'Api::createMaster/$1', ['filter' => 'auth:super_admin,admin']);
    $routes->delete('master/(:segment)/(:num)', 'Api::deleteMaster/$1/$2', ['filter' => 'auth:super_admin,admin']);
    $routes->post('orders', 'Api::createOrder', ['filter' => 'auth:super_admin,production_manager,admin']);
    $routes->post('orders/(:num)/start', 'Api::startOrder/$1', ['filter' => 'auth:super_admin,production_operator,admin']);
    $routes->post('orders/(:num)/production', 'Api::addProduction/$1', ['filter' => 'auth:super_admin,production_operator,admin']);
    $routes->post('orders/(:num)/inspections', 'Api::addInspection/$1', ['filter' => 'auth:super_admin,qc,admin']);
    $routes->post('reset', 'Api::reset', ['filter' => 'auth:super_admin']);
});
