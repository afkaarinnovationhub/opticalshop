<?php
/**
 * Route table. Third argument = access rule ('guest', 'auth' or a permission
 * key from App\Core\Permission). Checked server-side on every request.
 *
 * @var App\Core\Router $router
 */
use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\BranchController;
use App\Controllers\CategoryController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\ExamController;
use App\Controllers\ImportController;
use App\Controllers\JobOrderController;
use App\Controllers\MediaController;
use App\Controllers\PaymentController;
use App\Controllers\PosController;
use App\Controllers\ProductController;
use App\Controllers\PurchaseController;
use App\Controllers\SaleController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\SettingController;
use App\Controllers\StockController;
use App\Controllers\SupplierController;
use App\Controllers\UserController;

// Auth
$router->get('/login',  [AuthController::class, 'showLogin'], 'guest');
$router->post('/login', [AuthController::class, 'login'], 'guest');
$router->post('/logout', [AuthController::class, 'logout'], 'auth');

// Dashboard + branch switch (admin check inside)
$router->get('/', [DashboardController::class, 'index'], 'dashboard.view');
$router->post('/switch-branch', [DashboardController::class, 'switchBranch'], 'auth');

// Own profile
$router->get('/profile/password',  [ProfileController::class, 'password'], 'auth');
$router->post('/profile/password', [ProfileController::class, 'updatePassword'], 'auth');

// Uploaded media (logos)
$router->get('/media/logo/{any}', [MediaController::class, 'logo'], 'public');

// Branches (admin)
$router->get('/branches',             [BranchController::class, 'index'],  'branches.manage');
$router->get('/branches/create',      [BranchController::class, 'create'], 'branches.manage');
$router->post('/branches',            [BranchController::class, 'store'],  'branches.manage');
$router->get('/branches/{id}/edit',   [BranchController::class, 'edit'],   'branches.manage');
$router->post('/branches/{id}',       [BranchController::class, 'update'], 'branches.manage');

// Users (admin)
$router->get('/users',                [UserController::class, 'index'],  'users.manage');
$router->get('/users/create',         [UserController::class, 'create'], 'users.manage');
$router->post('/users',               [UserController::class, 'store'],  'users.manage');
$router->get('/users/{id}/edit',      [UserController::class, 'edit'],   'users.manage');
$router->post('/users/{id}',          [UserController::class, 'update'], 'users.manage');

// Settings (admin)
$router->get('/settings',                        [SettingController::class, 'index'],               'settings.manage');
$router->post('/settings',                       [SettingController::class, 'update'],              'settings.manage');
$router->post('/settings/payment-methods',       [SettingController::class, 'storePaymentMethod'],  'settings.manage');
$router->post('/settings/payment-methods/{id}',  [SettingController::class, 'updatePaymentMethod'], 'settings.manage');

// Customers (Phase 1) - shared across branches

$router->get('/customers',               [CustomerController::class, 'index'],   'customers.view');
$router->get('/customers/search.json',  [CustomerController::class, 'searchJson'], 'customers.view');
$router->post('/customers/quick',        [CustomerController::class, 'quickStore'], 'customers.create');
$router->get('/customers/create',        [CustomerController::class, 'create'],  'customers.create');
$router->post('/customers',              [CustomerController::class, 'store'],   'customers.create');
$router->get('/customers/{any}',         [CustomerController::class, 'show'],    'customers.view'); // C-000123 (old numeric links redirect)
$router->get('/customers/{id}/edit',     [CustomerController::class, 'edit'],    'customers.edit');
$router->post('/customers/{id}',         [CustomerController::class, 'update'],  'customers.edit');
$router->post('/customers/{id}/delete',  [CustomerController::class, 'destroy'], 'customers.delete');

// Exams / prescriptions (Phase 1)
$router->get('/exams',                   [ExamController::class, 'index'],  'exams.view');
$router->get('/exams/create',            [ExamController::class, 'create'], 'exams.manage');
$router->post('/exams',                  [ExamController::class, 'store'],  'exams.manage');
$router->get('/exams/{id}',              [ExamController::class, 'show'],   'exams.view');
$router->get('/exams/{id}/edit',         [ExamController::class, 'edit'],   'exams.manage');
$router->post('/exams/{id}',             [ExamController::class, 'update'], 'exams.manage');
$router->get('/exams/{id}/print',        [ExamController::class, 'print'],  'exams.view');

// Inventory (Phase 2)
$router->get('/categories',              [CategoryController::class, 'index'],  'products.manage');
$router->post('/categories',             [CategoryController::class, 'store'],  'products.manage');
$router->post('/categories/{id}',        [CategoryController::class, 'update'], 'products.manage');

$router->get('/products',                [ProductController::class, 'index'],   'stock.view');
$router->get('/products/search',         [ProductController::class, 'search'],  'stock.view');
$router->get('/products/create',         [ProductController::class, 'create'],  'products.manage');
$router->post('/products',               [ProductController::class, 'store'],   'products.manage');
$router->get('/products/{id}',           [ProductController::class, 'show'],    'stock.view');
$router->get('/products/{id}/edit',      [ProductController::class, 'edit'],    'products.manage');
$router->post('/products/{id}',          [ProductController::class, 'update'],  'products.manage');
$router->post('/products/{id}/delete',   [ProductController::class, 'destroy'], 'products.manage');

$router->get('/stock/in',                [StockController::class, 'inForm'],      'stock.in');
$router->post('/stock/in',               [StockController::class, 'inStore'],     'stock.in');
$router->get('/stock/adjust',            [StockController::class, 'adjustForm'],  'stock.adjust');
$router->post('/stock/adjust',           [StockController::class, 'adjustStore'], 'stock.adjust');
$router->get('/stock/movements',         [StockController::class, 'movements'],   'stock.view');
$router->get('/stock/low',               [StockController::class, 'low'],         'stock.view');

// CSV import (Phase 2)
$router->get('/import',                  [ImportController::class, 'index'],    'import.run');
$router->get('/import/template/{any}',   [ImportController::class, 'template'], 'import.run');
$router->post('/import/upload',          [ImportController::class, 'upload'],   'import.run');
$router->get('/import/map',              [ImportController::class, 'map'],      'import.run');
$router->post('/import/map',             [ImportController::class, 'saveMap'],  'import.run');
$router->get('/import/preview',          [ImportController::class, 'preview'],  'import.run');
$router->post('/import/run',             [ImportController::class, 'run'],      'import.run');
$router->post('/import/cancel',          [ImportController::class, 'cancel'],   'import.run');

// POS & payments (Phase 3)
$router->get('/pos',                     [PosController::class, 'index'],        'pos.use');
$router->post('/pos',                    [PosController::class, 'store'],        'pos.use');
$router->get('/pos/customer/{id}',       [PosController::class, 'customerInfo'], 'pos.use');
$router->get('/pos/products',             [PosController::class, 'products'],     'pos.use');

$router->get('/sales',                   [SaleController::class, 'index'],   'pos.use');
$router->get('/sales/{id}',              [SaleController::class, 'show'],    'pos.use');
$router->get('/sales/{id}/receipt',      [SaleController::class, 'receipt'], 'pos.use');
$router->post('/sales/{id}/void',        [SaleController::class, 'void'],    'sales.void');

$router->get('/payments',                [PaymentController::class, 'index'], 'payments.receive');
$router->get('/payments/{id}',           [PaymentController::class, 'receive'], 'payments.receive');
$router->post('/payments/{id}',          [PaymentController::class, 'store'], 'payments.receive');

// Job orders (Phase 4)
$router->get('/job-orders',               [JobOrderController::class, 'index'],  'joborders.view');
$router->get('/job-orders/{id}',          [JobOrderController::class, 'show'],   'joborders.view');
$router->get('/job-orders/{id}/card',     [JobOrderController::class, 'card'],   'joborders.view');
$router->post('/job-orders/{id}/status',  [JobOrderController::class, 'status'], 'joborders.update');
$router->get('/sales/{id}/job',           [JobOrderController::class, 'create'], 'joborders.update');
$router->post('/sales/{id}/job',          [JobOrderController::class, 'store'],  'joborders.update');

// Reports & audit (Phase 5)
$router->get('/reports',        [ReportController::class, 'index'], 'reports.view');
$router->get('/reports/{any}',  [ReportController::class, 'show'],  'reports.view');
$router->get('/audit',          [AuditController::class, 'index'],  'audit.view');

// Suppliers, purchase invoices (payables), supplier payments
$router->get('/suppliers',                   [SupplierController::class, 'index'],   'suppliers.manage');
$router->get('/suppliers/create',            [SupplierController::class, 'create'],  'suppliers.manage');
$router->post('/suppliers',                  [SupplierController::class, 'store'],   'suppliers.manage');
$router->get('/suppliers/{id}',              [SupplierController::class, 'show'],    'suppliers.manage');
$router->get('/suppliers/{id}/edit',         [SupplierController::class, 'edit'],    'suppliers.manage');
$router->post('/suppliers/{id}',             [SupplierController::class, 'update'],  'suppliers.manage');
$router->get('/suppliers/{id}/statement',    [SupplierController::class, 'statement'],      'suppliers.manage');
$router->get('/suppliers/{id}/statement/print', [SupplierController::class, 'statementPrint'], 'suppliers.manage');
$router->get('/suppliers/{id}/pay',          [SupplierController::class, 'payForm'], 'suppliers.manage');
$router->post('/suppliers/{id}/pay',         [SupplierController::class, 'pay'],     'suppliers.manage');
$router->get('/suppliers/{id}/opening',      [SupplierController::class, 'openingForm'], 'suppliers.manage');
$router->post('/suppliers/{id}/opening',     [SupplierController::class, 'opening'], 'suppliers.manage');
$router->get('/purchases',                   [PurchaseController::class, 'index'],   'suppliers.manage');
$router->get('/purchases/{id}',              [PurchaseController::class, 'show'],    'suppliers.manage');
$router->get('/purchases/{id}/print',        [PurchaseController::class, 'print'],   'suppliers.manage');
$router->post('/purchases/{id}/pay',         [PurchaseController::class, 'pay'],     'suppliers.manage');
$router->get('/purchases/{id}/void',         [PurchaseController::class, 'voidForm'], 'suppliers.manage');
$router->post('/purchases/{id}/void',        [PurchaseController::class, 'void'],    'suppliers.manage');
$router->get('/supplier-payments/{id}/print',[PurchaseController::class, 'voucher'], 'suppliers.manage');
$router->get('/supplier-payments/{id}/void', [PurchaseController::class, 'voidPaymentForm'], 'suppliers.manage');
$router->post('/supplier-payments/{id}/void',[PurchaseController::class, 'voidPayment'], 'suppliers.manage');
