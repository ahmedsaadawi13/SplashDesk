<?php
// FILE: /public/index.php

/**
 * SplashDesk - Application Entry Point
 *
 * All requests are routed through this file
 *
 * @package SplashDesk
 * @version 1.0.0
 */

// Set timezone
date_default_timezone_set('UTC');

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load core classes
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/View.php';

// Create router
$router = new Router();

// =====================================================
// PUBLIC ROUTES
// =====================================================

// Authentication
$router->get('/', 'AuthController', 'login');
$router->get('/login', 'AuthController', 'login');
$router->post('/login', 'AuthController', 'loginPost');
$router->get('/logout', 'AuthController', 'logout');
$router->get('/register', 'AuthController', 'register');
$router->post('/register', 'AuthController', 'registerPost');

// Customer Portal
$router->get('/portal', 'PortalController', 'index');
$router->post('/portal/submit', 'PortalController', 'submitTicket');
$router->get('/portal/ticket/:ticket_number', 'PortalController', 'viewTicket');
$router->post('/portal/ticket/:ticket_number/reply', 'PortalController', 'addReply');

// =====================================================
// API ROUTES
// =====================================================

$router->post('/api/tickets', 'ApiController', 'createTicket');
$router->get('/api/tickets/:id', 'ApiController', 'getTicket');
$router->post('/api/email-to-ticket', 'ApiController', 'emailToTicket');

// =====================================================
// AUTHENTICATED ROUTES
// =====================================================

// Dashboard
$router->get('/dashboard', 'DashboardController', 'index');

// Tickets
$router->get('/tickets', 'TicketsController', 'index');
$router->get('/tickets/create', 'TicketsController', 'create');
$router->post('/tickets', 'TicketsController', 'store');
$router->get('/tickets/:id', 'TicketsController', 'show');
$router->post('/tickets/:id/message', 'TicketsController', 'addMessage');
$router->post('/tickets/:id/status', 'TicketsController', 'updateStatus');
$router->post('/tickets/:id/priority', 'TicketsController', 'updatePriority');
$router->post('/tickets/:id/assign', 'TicketsController', 'assign');
$router->post('/tickets/:id/tags', 'TicketsController', 'addTag');
$router->post('/tickets/:id/tags/:tag_id/remove', 'TicketsController', 'removeTag');

// Contacts
$router->get('/contacts', 'ContactsController', 'index');
$router->get('/contacts/create', 'ContactsController', 'create');
$router->post('/contacts', 'ContactsController', 'store');
$router->get('/contacts/:id', 'ContactsController', 'show');
$router->get('/contacts/:id/edit', 'ContactsController', 'edit');
$router->post('/contacts/:id', 'ContactsController', 'update');
$router->post('/contacts/:id/delete', 'ContactsController', 'delete');

// Settings (placeholder - can be expanded)
// $router->get('/settings', 'SettingsController', 'index');
// $router->get('/settings/departments', 'SettingsController', 'departments');
// $router->get('/settings/users', 'SettingsController', 'users');
// $router->get('/settings/billing', 'SettingsController', 'billing');

// Dispatch request
$router->dispatch();
