<?php
/**
 * ROUTES: URL  ->  Controller method  (+ required permission)
 *
 *   $router->get('customers/{id}', [CustomerController::class, 'show'], 'customers.view');
 *
 * - Router::PUBLIC  : no login needed
 * - null            : any logged-in user
 * - 'xxx.yyy'       : permission from config/permissions.php
 * Every POST route is also protected by the CSRF check in the router.
 */
declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\CollectionController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\DeviceController;
use App\Controllers\InventoryController;
use App\Controllers\InvoiceController;
use App\Controllers\NotificationController;
use App\Controllers\PaymentController;
use App\Controllers\ProfileController;
use App\Controllers\PurchaseController;
use App\Controllers\QuotationController;
use App\Controllers\RepairController;
use App\Controllers\ReportController;
use App\Controllers\SetupController;
use App\Controllers\SettingController;
use App\Controllers\SupplierController;
use App\Controllers\TechnicianController;
use App\Controllers\UserController;
use App\Core\Router;

/** @var Router $router */

// Authentication & first-time setup
$router->get('login', [AuthController::class, 'showLogin'], Router::PUBLIC);
$router->post('login', [AuthController::class, 'login'], Router::PUBLIC);
$router->post('logout', [AuthController::class, 'logout']);
$router->get('setup', [SetupController::class, 'show'], Router::PUBLIC);
$router->post('setup/install', [SetupController::class, 'install'], Router::PUBLIC);
$router->post('setup', [SetupController::class, 'store'], Router::PUBLIC);

// Dashboard & search
$router->get('dashboard', [DashboardController::class, 'index'], 'dashboard.view');
$router->get('search', [DashboardController::class, 'search'], 'dashboard.view');

// Customers
$router->get('customers', [CustomerController::class, 'index'], 'customers.view');
$router->get('customers/create', [CustomerController::class, 'create'], 'customers.manage');
$router->post('customers', [CustomerController::class, 'store'], 'customers.manage');
$router->get('customers/{id}', [CustomerController::class, 'show'], 'customers.view');
$router->get('customers/{id}/edit', [CustomerController::class, 'edit'], 'customers.manage');
$router->post('customers/{id}', [CustomerController::class, 'update'], 'customers.manage');
$router->post('customers/{id}/archive', [CustomerController::class, 'archive'], 'customers.archive');
$router->post('customers/{id}/restore', [CustomerController::class, 'restore'], 'customers.archive');
$router->get('customers/{id}/devices', [CustomerController::class, 'devicesJson'], 'devices.view');

// Devices
$router->get('devices', [DeviceController::class, 'index'], 'devices.view');
$router->get('devices/create', [DeviceController::class, 'create'], 'devices.manage');
$router->post('devices', [DeviceController::class, 'store'], 'devices.manage');
$router->get('devices/{id}', [DeviceController::class, 'show'], 'devices.view');
$router->get('devices/{id}/edit', [DeviceController::class, 'edit'], 'devices.manage');
$router->post('devices/{id}', [DeviceController::class, 'update'], 'devices.manage');
$router->post('devices/{id}/archive', [DeviceController::class, 'archive'], 'devices.manage');

// Repair jobs
$router->get('repairs', [RepairController::class, 'index'], 'repairs.view');
$router->get('repairs/create', [RepairController::class, 'create'], 'repairs.create');
$router->post('repairs', [RepairController::class, 'store'], 'repairs.create');
$router->get('repairs/{id}', [RepairController::class, 'show'], 'repairs.view');
$router->get('repairs/{id}/edit', [RepairController::class, 'edit'], 'repairs.edit');
$router->post('repairs/{id}', [RepairController::class, 'update'], 'repairs.edit');
$router->post('repairs/{id}/assign', [RepairController::class, 'assign'], 'repairs.assign');
$router->post('repairs/{id}/status', [RepairController::class, 'status'], 'repairs.status');
$router->get('repairs/{id}/diagnosis', [RepairController::class, 'diagnosisForm'], 'repairs.diagnose');
$router->post('repairs/{id}/diagnosis', [RepairController::class, 'diagnose'], 'repairs.diagnose');
$router->post('repairs/{id}/notes', [RepairController::class, 'addNote'], 'repairs.notes');
$router->post('repairs/{id}/parts', [RepairController::class, 'requestPart'], 'parts.request');
$router->post('repair-parts/{id}/issue', [RepairController::class, 'issuePart'], 'parts.issue');
$router->post('repair-parts/{id}/reject', [RepairController::class, 'rejectPart'], 'repairs.view');
$router->post('repair-parts/{id}/return', [RepairController::class, 'returnPart'], 'parts.return');
$router->get('repairs/{id}/job-card', [RepairController::class, 'jobCard'], 'repairs.view');

// Quotations
$router->get('quotations', [QuotationController::class, 'index'], 'quotations.view');
$router->get('repairs/{id}/quotations/create', [QuotationController::class, 'create'], 'quotations.manage');
$router->post('repairs/{id}/quotations', [QuotationController::class, 'store'], 'quotations.manage');
$router->get('quotations/{id}', [QuotationController::class, 'show'], 'quotations.view');
$router->post('quotations/{id}/respond', [QuotationController::class, 'respond'], 'quotations.manage');
$router->get('quotations/{id}/print', [QuotationController::class, 'print'], 'quotations.view');

// Technicians
$router->get('technicians', [TechnicianController::class, 'index'], 'technicians.view');
$router->get('technicians/create', [TechnicianController::class, 'create'], 'technicians.manage');
$router->post('technicians', [TechnicianController::class, 'store'], 'technicians.manage');
$router->get('technicians/{id}', [TechnicianController::class, 'show'], 'technicians.view');
$router->get('technicians/{id}/edit', [TechnicianController::class, 'edit'], 'technicians.manage');
$router->post('technicians/{id}', [TechnicianController::class, 'update'], 'technicians.manage');
$router->post('technicians/{id}/toggle', [TechnicianController::class, 'toggle'], 'technicians.manage');

// Inventory
$router->get('inventory', [InventoryController::class, 'index'], 'inventory.view');
$router->get('inventory/create', [InventoryController::class, 'create'], 'inventory.manage');
$router->post('inventory', [InventoryController::class, 'store'], 'inventory.manage');
$router->get('inventory/{id}', [InventoryController::class, 'show'], 'inventory.view');
$router->get('inventory/{id}/edit', [InventoryController::class, 'edit'], 'inventory.manage');
$router->post('inventory/{id}', [InventoryController::class, 'update'], 'inventory.manage');
$router->post('inventory/{id}/adjust', [InventoryController::class, 'adjust'], 'inventory.adjust');
$router->get('stock-movements', [InventoryController::class, 'movements'], 'inventory.movements');

// Suppliers & purchases
$router->get('suppliers', [SupplierController::class, 'index'], 'suppliers.view');
$router->get('suppliers/create', [SupplierController::class, 'create'], 'suppliers.manage');
$router->post('suppliers', [SupplierController::class, 'store'], 'suppliers.manage');
$router->get('suppliers/{id}', [SupplierController::class, 'show'], 'suppliers.view');
$router->get('suppliers/{id}/edit', [SupplierController::class, 'edit'], 'suppliers.manage');
$router->post('suppliers/{id}', [SupplierController::class, 'update'], 'suppliers.manage');
$router->post('suppliers/{id}/toggle', [SupplierController::class, 'toggle'], 'suppliers.manage');
$router->get('purchases', [PurchaseController::class, 'index'], 'purchases.view');
$router->get('purchases/create', [PurchaseController::class, 'create'], 'purchases.manage');
$router->post('purchases', [PurchaseController::class, 'store'], 'purchases.manage');
$router->get('purchases/{id}', [PurchaseController::class, 'show'], 'purchases.view');
$router->post('purchases/{id}/receive', [PurchaseController::class, 'receive'], 'purchases.manage');
$router->post('purchases/{id}/cancel', [PurchaseController::class, 'cancel'], 'purchases.manage');

// Invoices & payments
$router->get('invoices', [InvoiceController::class, 'index'], 'invoices.view');
$router->post('repairs/{id}/invoice', [InvoiceController::class, 'store'], 'invoices.manage');
$router->get('invoices/{id}', [InvoiceController::class, 'show'], 'invoices.view');
$router->post('invoices/{id}/items', [InvoiceController::class, 'addItem'], 'invoices.manage');
$router->post('invoice-items/{id}/delete', [InvoiceController::class, 'removeItem'], 'invoices.manage');
$router->post('invoices/{id}/discount', [InvoiceController::class, 'discount'], 'invoices.discount');
$router->post('invoices/{id}/void', [InvoiceController::class, 'void'], 'invoices.void');
$router->get('invoices/{id}/print', [InvoiceController::class, 'print'], 'invoices.view');
$router->get('payments', [PaymentController::class, 'index'], 'payments.view');
$router->post('invoices/{id}/payments', [PaymentController::class, 'store'], 'payments.record');
$router->get('payments/{id}/receipt', [PaymentController::class, 'receipt'], 'payments.view');
$router->post('payments/{id}/reverse', [PaymentController::class, 'reverse'], 'payments.reverse');

// Collections
$router->get('collections', [CollectionController::class, 'index'], 'collections.view');
$router->get('repairs/{id}/collect', [CollectionController::class, 'create'], 'collections.manage');
$router->post('repairs/{id}/collect', [CollectionController::class, 'store'], 'collections.manage');

// Reports
$router->get('reports', [ReportController::class, 'index'], 'reports.view');
$router->get('reports/repairs', [ReportController::class, 'repairs'], 'reports.view');
$router->get('reports/technicians', [ReportController::class, 'technicians'], 'reports.view');
$router->get('reports/customers', [ReportController::class, 'customers'], 'reports.view');
$router->get('reports/inventory', [ReportController::class, 'inventory'], 'reports.view');
$router->get('reports/parts-usage', [ReportController::class, 'partsUsage'], 'reports.view');
$router->get('reports/revenue', [ReportController::class, 'revenue'], 'reports.financial');
$router->get('reports/outstanding', [ReportController::class, 'outstanding'], 'reports.financial');
$router->get('reports/purchases', [ReportController::class, 'purchases'], 'reports.financial');

// Notifications
$router->get('notifications', [NotificationController::class, 'index'], 'notifications.view');
$router->post('notifications/{id}/open', [NotificationController::class, 'open'], 'notifications.view');
$router->post('notifications/read-all', [NotificationController::class, 'readAll'], 'notifications.view');

// Administration
$router->get('users', [UserController::class, 'index'], 'users.manage');
$router->get('users/create', [UserController::class, 'create'], 'users.manage');
$router->post('users', [UserController::class, 'store'], 'users.manage');
$router->get('users/{id}/edit', [UserController::class, 'edit'], 'users.manage');
$router->post('users/{id}', [UserController::class, 'update'], 'users.manage');
$router->post('users/{id}/toggle', [UserController::class, 'toggle'], 'users.manage');
$router->get('audit-logs', [AuditLogController::class, 'index'], 'audit.view');
$router->get('settings', [SettingController::class, 'index'], 'settings.manage');
$router->post('settings', [SettingController::class, 'update'], 'settings.manage');
$router->post('settings/part-categories', [SettingController::class, 'addPartCategory'], 'settings.manage');
$router->post('settings/backup', [SettingController::class, 'backup'], 'backup.run');

// Own profile
$router->get('profile', [ProfileController::class, 'show'], 'profile.manage');
$router->post('profile', [ProfileController::class, 'update'], 'profile.manage');
$router->post('profile/password', [ProfileController::class, 'password'], 'profile.manage');
