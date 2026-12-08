<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);
$routes->get('/', 'Events::home');
$routes->get('events', 'Events::index');
$routes->get('events/(:segment)', 'Events::show/$1');
$routes->get('login', 'Auth::form/login');
$routes->get('register', 'Auth::form/register');
$routes->post('auth/login', 'Auth::login');
$routes->post('auth/register', 'Auth::register');
$routes->post('logout', 'Auth::logout', ['filter' => 'auth']);
$routes->post('webhooks/payment', 'Bookings::webhook');

$routes->group('customer', ['filter' => 'auth:customer'], static function ($routes) {
    $routes->get('dashboard', 'Bookings::index');
    $routes->get('bookings', 'Bookings::index');
    $routes->post('bookings', 'Bookings::store');
    $routes->get('bookings/(:segment)', 'Bookings::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'Bookings::cancel/$1');
    $routes->post('payments', 'Bookings::payment');
    $routes->get('tickets', 'Bookings::tickets');
    $routes->get('tickets/(:segment)/pdf', 'Bookings::pdf/$1');
});
$routes->group('admin', ['filter' => 'auth:admin,organizer'], static function ($routes) {
    $routes->get('dashboard', 'Management::dashboard');
    $routes->get('events', 'Management::events');
    $routes->get('events/new', 'Management::eventForm');
    $routes->get('events/(:num)/edit', 'Management::eventForm/$1');
    $routes->post('events', 'Management::saveEvent');
    $routes->put('events/(:num)', 'Management::saveEvent/$1');
    $routes->delete('events/(:num)', 'Management::archive/$1');
    $routes->get('events/(:num)/tickets', 'Management::tiers/$1');
    $routes->post('events/(:num)/tickets', 'Management::saveTier/$1');
    $routes->post('events/(:num)/tickets/(:num)', 'Management::saveTier/$1/$2');
    $routes->post('events/(:num)/officers', 'Management::assign/$1');
    $routes->get('bookings', 'Management::transactions/bookings');
    $routes->get('payments', 'Management::transactions/payments');
    $routes->get('reports', 'Management::report');
    $routes->get('reports/(csv|pdf)', 'Management::report/$1');
});
$routes->group('admin', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->get('users', 'Management::users');
    $routes->post('users', 'Management::saveUser');
    $routes->post('users/(:num)', 'Management::saveUser/$1');
    $routes->get('categories', 'Management::categories');
    $routes->post('categories', 'Management::saveCategory');
    $routes->post('categories/(:num)', 'Management::saveCategory/$1');
    $routes->delete('categories/(:num)', 'Management::deleteCategory/$1');
});
$routes->get('check-in', 'CheckIn::index', ['filter' => 'auth:admin,organizer,officer']);
$routes->post('check-in', 'CheckIn::store', ['filter' => 'auth:admin,organizer,officer']);
