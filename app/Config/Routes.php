<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('about', 'Home::about');
$routes->get('products', 'Home::products');
$routes->get('contact', 'Home::contact');
$routes->get('profile', 'Home::profile');
$routes->post('profile', 'Home::profile');
$routes->addRedirect('account', 'profile');
$routes->get('cart', 'Home::cart');
$routes->get('login', 'Home::login');
$routes->get('logout', 'Home::logout');
$routes->get('signup', 'Home::signup');
$routes->post('login', 'Home::login');
$routes->post('signup', 'Home::signup');
$routes->post('cart/add', 'Home::cartAdd');
$routes->post('cart/update', 'Home::cartUpdate');
$routes->post('cart/remove', 'Home::cartRemove');

$routes->group('admin', static function ($routes) {
    $routes->get('/', 'Admin::index');
    $routes->get('overview', 'Admin::overview');
    $routes->get('products', 'Admin::products');
    $routes->get('products/create', 'Admin::productCreate');
    $routes->post('products', 'Admin::productStore');
    $routes->get('products/([0-9]+)/edit', 'Admin::productEdit');
    $routes->post('products/([0-9]+)', 'Admin::productUpdate');
    $routes->post('products/([0-9]+)/retire', 'Admin::productRetire');
    $routes->post('products/([0-9]+)/restore', 'Admin::productRestore');
    $routes->get('orders', 'Admin::orders');
    $routes->get('users', 'Admin::users');
});
