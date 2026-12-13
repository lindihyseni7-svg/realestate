<?php
declare(strict_types=1);

use RealEstate\Controllers\Account;
use RealEstate\Controllers\Admin;
use RealEstate\Controllers\AgencyController;
use RealEstate\Controllers\AuthController;
use RealEstate\Controllers\HealthController;
use RealEstate\Controllers\ListingController;
use RealEstate\Controllers\SiteController;

/** @var RealEstate\Core\Router $router */

$slug = '{slug:[a-z0-9-]+}';

// Public site
$router->get('/', [SiteController::class, 'home']);
$router->get('/properties', [ListingController::class, 'index']);
$router->get("/properties/{$slug}", [ListingController::class, 'show']);
$router->post("/properties/{$slug}/inquire", [ListingController::class, 'inquire']);
$router->post("/properties/{$slug}/message", [ListingController::class, 'message']);
$router->post("/properties/{$slug}/report", [ListingController::class, 'report']);
$router->post('/favorites/{id:\d+}', [ListingController::class, 'favorite']);
$router->get('/saved', [ListingController::class, 'saved']);
$router->get('/compare', [ListingController::class, 'compare']);
$router->get('/map', [ListingController::class, 'map']);
$router->get('/agencies', [AgencyController::class, 'index']);
$router->get("/agencies/{$slug}", [AgencyController::class, 'show']);
$router->post("/agencies/{$slug}/contact", [AgencyController::class, 'contact']);
$router->get("/agents/{$slug}", [AgencyController::class, 'agent']);
$router->get('/mortgage', [SiteController::class, 'mortgage']);
$router->get('/about', [SiteController::class, 'about']);
$router->get('/contact', [SiteController::class, 'contact']);
$router->post('/contact', [SiteController::class, 'sendContact']);

// Addresses from earlier versions of the site
$router->get('/listings', [SiteController::class, 'legacyListings']);
$router->get("/listings/{$slug}", [SiteController::class, 'legacyListing']);
$router->get('/agents', [SiteController::class, 'legacyAgents']);
$router->get('/buy', [SiteController::class, 'legacyListings']);
$router->get('/dashboard', [SiteController::class, 'legacyDashboard']);

// Deployment check, only while debug mode is on
$router->get('/_health', [HealthController::class, 'index']);

// Authentication
$router->get('/login', [AuthController::class, 'form']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'forgotForm']);
$router->post('/forgot-password', [AuthController::class, 'forgot']);
$router->get('/reset-password/{token:[a-f0-9]+}', [AuthController::class, 'resetForm']);
$router->post('/reset-password/{token:[a-f0-9]+}', [AuthController::class, 'reset']);

// User dashboard
$router->get('/account', [Account\OverviewController::class, 'index']);
$router->get('/account/listings', [Account\ListingController::class, 'index']);
$router->get('/account/listings/new', [Account\ListingController::class, 'create']);
$router->post('/account/listings', [Account\ListingController::class, 'store']);
$router->get('/account/listings/{id:\d+}', [Account\ListingController::class, 'edit']);
$router->post('/account/listings/{id:\d+}', [Account\ListingController::class, 'update']);
$router->post('/account/listings/{id:\d+}/status', [Account\ListingController::class, 'status']);
$router->post('/account/listings/{id:\d+}/delete', [Account\ListingController::class, 'destroy']);
$router->post('/account/listings/{id:\d+}/photos', [Account\ListingController::class, 'uploadPhotos']);
$router->post('/account/listings/{id:\d+}/photos/{photo:\d+}/cover', [Account\ListingController::class, 'coverPhoto']);
$router->post('/account/listings/{id:\d+}/photos/{photo:\d+}/delete', [Account\ListingController::class, 'deletePhoto']);
$router->get('/account/favorites', [Account\FavoriteController::class, 'index']);
$router->get('/account/searches', [Account\SearchController::class, 'index']);
$router->post('/account/searches', [Account\SearchController::class, 'store']);
$router->get('/account/searches/{id:\d+}', [Account\SearchController::class, 'open']);
$router->post('/account/searches/{id:\d+}/delete', [Account\SearchController::class, 'destroy']);
$router->get('/account/messages', [Account\MessageController::class, 'index']);
$router->get('/account/messages/{id:\d+}', [Account\MessageController::class, 'show']);
$router->post('/account/messages/{id:\d+}', [Account\MessageController::class, 'reply']);
$router->get('/account/profile', [Account\ProfileController::class, 'edit']);
$router->post('/account/profile', [Account\ProfileController::class, 'update']);
$router->get('/account/settings', [Account\ProfileController::class, 'settings']);
$router->post('/account/password', [Account\ProfileController::class, 'password']);
$router->post('/account/delete', [Account\ProfileController::class, 'destroy']);

// Admin panel
$router->get('/admin', [Admin\DashboardController::class, 'index']);
$router->get('/admin/analytics', [Admin\DashboardController::class, 'analytics']);

$router->get('/admin/listings', [Admin\ListingController::class, 'index']);
$router->get('/admin/listings/new', [Admin\ListingController::class, 'create']);
$router->post('/admin/listings', [Admin\ListingController::class, 'store']);
$router->get('/admin/listings/{id:\d+}', [Admin\ListingController::class, 'edit']);
$router->post('/admin/listings/{id:\d+}', [Admin\ListingController::class, 'update']);
$router->post('/admin/listings/{id:\d+}/status', [Admin\ListingController::class, 'status']);
$router->post('/admin/listings/{id:\d+}/moderate', [Admin\ListingController::class, 'moderate']);
$router->post('/admin/listings/{id:\d+}/verify', [Admin\ListingController::class, 'verify']);
$router->post('/admin/listings/{id:\d+}/feature', [Admin\ListingController::class, 'feature']);
$router->post('/admin/listings/{id:\d+}/delete', [Admin\ListingController::class, 'destroy']);
$router->post('/admin/listings/{id:\d+}/photos', [Admin\ListingController::class, 'uploadPhotos']);
$router->post('/admin/listings/{id:\d+}/photos/{photo:\d+}/cover', [Admin\ListingController::class, 'coverPhoto']);
$router->post('/admin/listings/{id:\d+}/photos/{photo:\d+}/delete', [Admin\ListingController::class, 'deletePhoto']);

$router->get('/admin/users', [Admin\UserController::class, 'index']);
$router->post('/admin/users/{id:\d+}/role', [Admin\UserController::class, 'role']);
$router->post('/admin/users/{id:\d+}/status', [Admin\UserController::class, 'status']);
$router->post('/admin/users/{id:\d+}/delete', [Admin\UserController::class, 'destroy']);

$router->get('/admin/inquiries', [Admin\InquiryController::class, 'index']);
$router->get('/admin/inquiries/{id:\d+}', [Admin\InquiryController::class, 'show']);
$router->post('/admin/inquiries/{id:\d+}/status', [Admin\InquiryController::class, 'status']);
$router->post('/admin/inquiries/{id:\d+}/delete', [Admin\InquiryController::class, 'destroy']);

$router->get('/admin/reports', [Admin\ReportController::class, 'index']);
$router->post('/admin/reports/{id:\d+}/status', [Admin\ReportController::class, 'status']);

$router->get('/admin/settings', [Admin\SettingsController::class, 'edit']);
$router->post('/admin/settings', [Admin\SettingsController::class, 'update']);
$router->get('/admin/outbox', [Admin\SettingsController::class, 'outbox']);

// Agencies, agents, categories, cities and amenities share one generic CRUD controller.
$resources = 'agencies|agents|types|locations|amenities';
$router->get("/admin/{resource:{$resources}}", [Admin\ResourceController::class, 'index']);
$router->get("/admin/{resource:{$resources}}/new", [Admin\ResourceController::class, 'create']);
$router->post("/admin/{resource:{$resources}}", [Admin\ResourceController::class, 'store']);
$router->get("/admin/{resource:{$resources}}/{id:\d+}", [Admin\ResourceController::class, 'edit']);
$router->post("/admin/{resource:{$resources}}/{id:\d+}", [Admin\ResourceController::class, 'update']);
$router->post("/admin/{resource:{$resources}}/{id:\d+}/delete", [Admin\ResourceController::class, 'destroy']);
