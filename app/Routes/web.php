<?php
/** @var \App\Core\Router $router */

// Dashboard (tout utilisateur hôtel connecté)
$router->get('/dashboard', 'DashboardController@index');

// Changement de mot de passe (tout utilisateur connecté)
$router->get('/change-password', 'AuthController@showChangePassword');
$router->post('/change-password', 'AuthController@changePassword');

// Catégories
$router->get('/categories', 'RoomCategoryController@index', 'categories.view');
$router->get('/categories/create', 'RoomCategoryController@create', 'categories.manage');
$router->post('/categories', 'RoomCategoryController@store', 'categories.manage');
$router->get('/categories/{id}/edit', 'RoomCategoryController@edit', 'categories.manage');
$router->post('/categories/{id}/update', 'RoomCategoryController@update', 'categories.manage');
$router->post('/categories/{id}/delete', 'RoomCategoryController@destroy', 'categories.manage');

// Chambres
$router->get('/rooms', 'RoomController@index', 'rooms.view');
$router->get('/rooms/create', 'RoomController@create', 'rooms.create');
$router->post('/rooms', 'RoomController@store', 'rooms.create');
$router->get('/rooms/{id}/edit', 'RoomController@edit', 'rooms.create');
$router->post('/rooms/{id}/update', 'RoomController@update', 'rooms.create');
$router->post('/rooms/{id}/delete', 'RoomController@destroy', 'rooms.delete');
$router->post('/rooms/{id}/status', 'RoomController@updateStatus', 'rooms.edit_or_create');

// Clients
$router->get('/clients', 'ClientController@index', 'clients.view');
$router->get('/clients/create', 'ClientController@create', 'clients.manage');
$router->post('/clients', 'ClientController@store', 'clients.manage');
$router->get('/clients/{id}/edit', 'ClientController@edit', 'clients.manage');
$router->post('/clients/{id}/update', 'ClientController@update', 'clients.manage');
$router->post('/clients/{id}/delete', 'ClientController@destroy', 'clients.manage');

// Séjours
$router->get('/stays', 'StayController@index', 'stays.view');
$router->get('/stays/create', 'StayController@create', 'stays.create');
$router->post('/stays', 'StayController@store', 'stays.create');
$router->post('/stays/{id}/checkout', 'StayController@checkout', 'stays.checkout');
$router->post('/stays/{id}/extend', 'StayController@extend', 'stays.extend');
$router->post('/stays/{id}/cancel', 'StayController@cancel', 'stays.checkout');

// Paiements & Reçus
$router->get('/stays/{id}/pay', 'PaymentController@showPay', 'payments.create');
$router->post('/stays/{id}/pay', 'PaymentController@processPay', 'payments.create');
$router->get('/receipts/{id}/print', 'PaymentController@printReceipt', 'payments.view');

// Réservations
$router->get('/reservations', 'ReservationController@index', 'reservations.view');
$router->post('/reservations', 'ReservationController@store', 'reservations.manage');
$router->post('/reservations/{id}/checkin', 'ReservationController@checkin', 'reservations.manage');
$router->post('/reservations/{id}/cancel', 'ReservationController@cancel', 'reservations.manage');

// Historique Paiements
$router->get('/payments', 'PaymentsHistoryController@index', 'payments.view');

// Dépenses
$router->get('/expenses', 'ExpenseController@index', 'expenses.view');
$router->post('/expenses', 'ExpenseController@store', 'expenses.create');

// Recettes & Rapports
$router->get('/revenues', 'ReportController@revenues', 'reports.view');
$router->get('/reports/export', 'ReportController@exportCsv', 'reports.view');
$router->get('/reports', 'ReportController@index', 'reports.view');

// Abonnement de l'hôtel (admin hôtel)
$router->get('/billing', 'BillingController@index', 'billing.view');
$router->post('/billing/report', 'BillingController@sendReport', 'billing.view');

// Paramètres
$router->get('/settings', 'SettingsController@index', 'settings.edit');
$router->post('/settings', 'SettingsController@update', 'settings.edit');

// Administration (contrôles internes Super Admin / Admin Hôtel conservés)
$router->get('/admin/dashboard', 'AdminController@dashboard', 'users.manage');
$router->get('/admin/hotels', 'AdminController@hotels', 'users.manage');
$router->post('/admin/hotels', 'AdminController@storeHotel', 'users.manage');
$router->get('/admin/users', 'AdminController@users', 'users.manage');
$router->post('/admin/users', 'AdminController@storeUser', 'users.manage');
$router->get('/admin/users/{id}/edit', 'AdminController@editUser', 'users.manage');
$router->post('/admin/users/{id}/update', 'AdminController@updateUser', 'users.manage');
$router->post('/admin/users/{id}/delete', 'AdminController@deleteUser', 'users.manage');
$router->post('/admin/hotels/{id}/toggle', 'AdminController@toggleHotel', 'users.manage');
$router->get('/admin/hotels/{id}/edit', 'AdminController@editHotel', 'users.manage');
$router->post('/admin/hotels/{id}/update', 'AdminController@updateHotel', 'users.manage');
$router->post('/admin/hotels/{id}/delete', 'AdminController@deleteHotel', 'users.manage');

// SaaS : abonnements et forfaits (Super Admin uniquement)
$router->get('/admin/subscriptions', 'SubscriptionController@index', 'subscriptions.manage');
$router->post('/admin/subscriptions/{hotelId}/activate', 'SubscriptionController@activate', 'subscriptions.manage');
$router->post('/admin/subscriptions/{hotelId}/cancel', 'SubscriptionController@cancel', 'subscriptions.manage');
$router->get('/admin/plans', 'SubscriptionController@plans', 'subscriptions.manage');
$router->post('/admin/plans/{id}/update', 'SubscriptionController@updatePlan', 'subscriptions.manage');
