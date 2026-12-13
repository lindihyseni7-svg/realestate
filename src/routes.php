<?php
declare(strict_types=1);

use RealEstate\Controllers\Admin;
use RealEstate\Controllers\AuthController;
use RealEstate\Controllers\ListingController;
use RealEstate\Controllers\SiteController;

/** @var RealEstate\Core\Router $router */

// Public site
$router->get('/', [SiteController::class, 'home']);
$router->get('/listings', [ListingController::class, 'index']);
$router->get('/listings/{slug:[a-z0-9-]+}', [ListingController::class, 'show']);
$router->post('/listings/{slug:[a-z0-9-]+}/inquire', [ListingController::class, 'inquire']);
$router->get('/agents', [SiteController::class, 'agents']);
$router->get('/contact', [SiteController::class, 'contact']);
$router->post('/contact', [SiteController::class, 'sendContact']);

// Old URLs from the first version of the site
$router->get('/buy', [SiteController::class, 'legacyListings']);
$router->get('/dashboard', [SiteController::class, 'legacyDashboard']);

// Authentication
$router->get('/login', [AuthController::class, 'form']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Dashboard
$router->get('/admin', [Admin\DashboardController::class, 'index']);

$router->get('/admin/listings', [Admin\ListingController::class, 'index']);
$router->get('/admin/listings/new', [Admin\ListingController::class, 'create']);
$router->post('/admin/listings', [Admin\ListingController::class, 'store']);
$router->get('/admin/listings/{id:\d+}', [Admin\ListingController::class, 'edit']);
$router->post('/admin/listings/{id:\d+}', [Admin\ListingController::class, 'update']);
$router->post('/admin/listings/{id:\d+}/status', [Admin\ListingController::class, 'status']);
$router->post('/admin/listings/{id:\d+}/delete', [Admin\ListingController::class, 'destroy']);
$router->post('/admin/listings/{id:\d+}/photos', [Admin\ListingController::class, 'uploadPhotos']);
$router->post('/admin/listings/{id:\d+}/photos/{photo:\d+}/cover', [Admin\ListingController::class, 'coverPhoto']);
$router->post('/admin/listings/{id:\d+}/photos/{photo:\d+}/delete', [Admin\ListingController::class, 'deletePhoto']);

$router->get('/admin/inquiries', [Admin\InquiryController::class, 'index']);
$router->get('/admin/inquiries/{id:\d+}', [Admin\InquiryController::class, 'show']);
$router->post('/admin/inquiries/{id:\d+}/status', [Admin\InquiryController::class, 'status']);
$router->post('/admin/inquiries/{id:\d+}/delete', [Admin\InquiryController::class, 'destroy']);

// Agents, property types, locations, amenities and users share one generic CRUD controller.
$resources = 'agents|types|locations|amenities|users';
$router->get("/admin/{resource:{$resources}}", [Admin\ResourceController::class, 'index']);
$router->get("/admin/{resource:{$resources}}/new", [Admin\ResourceController::class, 'create']);
$router->post("/admin/{resource:{$resources}}", [Admin\ResourceController::class, 'store']);
$router->get("/admin/{resource:{$resources}}/{id:\d+}", [Admin\ResourceController::class, 'edit']);
$router->post("/admin/{resource:{$resources}}/{id:\d+}", [Admin\ResourceController::class, 'update']);
$router->post("/admin/{resource:{$resources}}/{id:\d+}/delete", [Admin\ResourceController::class, 'destroy']);
