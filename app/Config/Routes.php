<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('about', 'Home::about');
$routes->get('products', 'Home::products');
$routes->get('contact', 'Home::contact');
$routes->get('profile', 'Home::profile');
$routes->post('profile', 'Home::profile');
$routes->post('profile/avatar', 'Home::avatarUpload');
$routes->post('profile/avatar/remove', 'Home::avatarRemove');
$routes->get('avatar/([A-Za-z0-9._-]+)', 'Home::avatarFile/$1');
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
$routes->post('checkout/place', 'Home::checkoutPlace');
$routes->get('order/([A-Za-z0-9-]+)', 'Home::orderPlaced');
$routes->post('order/cancel', 'Home::orderCancel');
$routes->post('notifications/open', 'Notifications::open');
$routes->post('notifications/read-all', 'Notifications::readAll');
$routes->get('notifications/poll', 'Notifications::poll');

$routes->group('admin', static function ($routes) {
    $routes->get('/', 'Admin::index');
    $routes->get('overview', 'Admin::overview');
    $routes->get('analytics', 'Admin::analytics');
    $routes->get('products', 'Admin::products');
    $routes->get('products/create', 'Admin::productCreate');
    $routes->post('products', 'Admin::productStore');
    $routes->get('products/([0-9]+)/edit', 'Admin::productEdit');
    $routes->post('products/([0-9]+)', 'Admin::productUpdate');
    $routes->post('products/([0-9]+)/retire', 'Admin::productRetire');
    $routes->post('products/([0-9]+)/restore', 'Admin::productRestore');
    $routes->post('products/([0-9]+)/delete', 'Admin::productDelete');
    $routes->get('orders', 'Admin::orders');
    $routes->get('orders/([A-Za-z0-9-]+)', 'Admin::orderShow');
    $routes->post('orders/([0-9]+)/status', 'Admin::orderStatus');
    $routes->get('users', 'Admin::users');
    $routes->get('users/([0-9]+)/edit', 'Admin::userEdit');
    $routes->post('users/([0-9]+)', 'Admin::userUpdate');
});
