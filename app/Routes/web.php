<?php
/** @var \App\Core\Router $router */

// Dashboard
$router->get('/dashboard', 'DashboardController@index');

// Auth
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');

// Catégories
$router->get('/categories', 'RoomCategoryController@index');
$router->get('/categories/create', 'RoomCategoryController@create');
$router->post('/categories', 'RoomCategoryController@store');
$router->get('/categories/{id}/edit', 'RoomCategoryController@edit');
$router->post('/categories/{id}/update', 'RoomCategoryController@update');
$router->post('/categories/{id}/delete', 'RoomCategoryController@destroy');

// Chambres
$router->get('/rooms', 'RoomController@index');
$router->get('/rooms/create', 'RoomController@create');
$router->post('/rooms', 'RoomController@store');
$router->get('/rooms/{id}/edit', 'RoomController@edit');
$router->post('/rooms/{id}/update', 'RoomController@update');
$router->post('/rooms/{id}/delete', 'RoomController@destroy');
$router->post('/rooms/{id}/status', 'RoomController@updateStatus');

// Clients
$router->get('/clients', 'ClientController@index');
$router->get('/clients/create', 'ClientController@create');
$router->post('/clients', 'ClientController@store');
$router->get('/clients/{id}/edit', 'ClientController@edit');
$router->post('/clients/{id}/update', 'ClientController@update');
$router->post('/clients/{id}/delete', 'ClientController@destroy');

// Séjours
$router->get('/stays', 'StayController@index');
$router->get('/stays/create', 'StayController@create');
$router->post('/stays', 'StayController@store');
$router->post('/stays/{id}/checkout', 'StayController@checkout');
$router->post('/stays/{id}/extend', 'StayController@extend');

// Paiements & Reçus
$router->get('/stays/{id}/pay', 'PaymentController@showPay');
$router->post('/stays/{id}/pay', 'PaymentController@processPay');
$router->get('/receipts/{id}/print', 'PaymentController@printReceipt');

// Réservations
$router->get('/reservations', 'ReservationController@index');
$router->post('/reservations', 'ReservationController@store');

// Historique Paiements
$router->get('/payments', 'PaymentsHistoryController@index');

// Dépenses
$router->get('/expenses', 'ExpenseController@index');
$router->post('/expenses', 'ExpenseController@store');

// Recettes & Rapports
$router->get('/revenues', 'ReportController@revenues');
$router->get('/reports', 'ReportController@index');

// Paramètres
$router->get('/settings', 'SettingsController@index');
$router->post('/settings', 'SettingsController@update');

// Super Admin
$router->get('/admin/dashboard', 'AdminController@dashboard');
$router->get('/admin/hotels', 'AdminController@hotels');
$router->post('/admin/hotels', 'AdminController@storeHotel');
$router->get('/admin/users', 'AdminController@users');
$router->post('/admin/users', 'AdminController@storeUser');

$router->get('/admin/users/{id}/edit', 'AdminController@editUser');
$router->post('/admin/users/{id}/update', 'AdminController@updateUser');
$router->post('/admin/users/{id}/delete', 'AdminController@deleteUser');
// Check-in de réservation
$router->post('/reservations/{id}/checkin', 'ReservationController@checkin');
$router->post('/admin/hotels/{id}/toggle', 'AdminController@toggleHotel');

$router->get('/admin/hotels/{id}/edit', 'AdminController@editHotel');
$router->post('/admin/hotels/{id}/update', 'AdminController@updateHotel');
$router->post('/admin/hotels/{id}/delete', 'AdminController@deleteHotel');