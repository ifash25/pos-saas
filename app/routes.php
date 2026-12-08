<?php
/**
 * Definisi route.
 * Variabel $router tersedia dari public/index.php.
 *
 * @var \App\Core\Router $router
 */

use App\Controllers\AuthController;
use App\Controllers\LandingController;
use App\Controllers\DashboardController;
use App\Controllers\IngredientController;
use App\Controllers\ProductController;
use App\Controllers\RecipeController;
use App\Controllers\SuperadminController;
use App\Controllers\CashierController;
use App\Controllers\ShiftController;
use App\Controllers\CategoryController;
use App\Controllers\KdsController;
use App\Controllers\PermissionController;
use App\Controllers\SelfOrderController;
use App\Controllers\TableController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\SubscriptionMiddleware;
use App\Middleware\FeatureMiddleware;

// ---------- Public ----------
$router->get('/', [LandingController::class, 'index']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], [new CsrfMiddleware()]);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [new CsrfMiddleware()]);
$router->post('/logout', [AuthController::class, 'logout'], [new CsrfMiddleware()]);

// ---------- Public Self-Order (QR Meja) ----------
// CSRF divalidasi di dalam controller (JSON body / header X-CSRF-Token).
$router->get('/q/{token}', [SelfOrderController::class, 'menu']);
$router->post('/q/{token}/order', [SelfOrderController::class, 'submitOrder']);
$router->get('/q/{token}/order/{orderId}', [SelfOrderController::class, 'orderStatus']);

// ---------- Owner / Staff (tenant scoped) ----------
$router->get('/dashboard', [DashboardController::class, 'index'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);

// Ingredients
$router->get('/ingredients', [IngredientController::class, 'index'], [new AuthMiddleware(['owner'])]);
$router->get('/ingredients/create', [IngredientController::class, 'create'], [new AuthMiddleware(['owner'])]);
$router->post('/ingredients', [IngredientController::class, 'store'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->get('/ingredients/{id}/edit', [IngredientController::class, 'edit'], [new AuthMiddleware(['owner'])]);
$router->post('/ingredients/{id}', [IngredientController::class, 'update'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/ingredients/{id}/delete', [IngredientController::class, 'destroy'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);

// Products
$router->get('/products', [ProductController::class, 'index'], [new AuthMiddleware(['owner'])]);
$router->get('/products/create', [ProductController::class, 'create'], [new AuthMiddleware(['owner'])]);
$router->post('/products', [ProductController::class, 'store'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->get('/products/{id}/edit', [ProductController::class, 'edit'], [new AuthMiddleware(['owner'])]);
$router->post('/products/{id}', [ProductController::class, 'update'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/products/{id}/delete', [ProductController::class, 'destroy'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);

// Recipes (BOM)
$router->get('/products/{id}/recipes', [RecipeController::class, 'index'], [new AuthMiddleware(['owner'])]);
$router->post('/products/{id}/recipes', [RecipeController::class, 'store'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/products/{id}/recipes/{recipeId}/delete', [RecipeController::class, 'destroy'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);

// ---------- Kasir & Shift ----------
$router->get('/shift', [ShiftController::class, 'index'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->post('/shift/open', [ShiftController::class, 'open'], [new AuthMiddleware(['owner', 'kasir', 'barista']), new CsrfMiddleware()]);
$router->post('/shift/close', [ShiftController::class, 'close'], [new AuthMiddleware(['owner', 'kasir', 'barista']), new CsrfMiddleware()]);

$router->get('/cashier', [CashierController::class, 'index'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->post('/cashier/checkout', [CashierController::class, 'checkout'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->get('/cashier/receipt/{id}', [CashierController::class, 'receipt'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->get('/api/cashier/transactions', [CashierController::class, 'transactions'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->get('/api/cashier/transactions/{id}', [CashierController::class, 'transactionDetail'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->post('/api/cashier/void', [CashierController::class, 'voidTransaction'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);
$router->post('/api/cashier/pay-pending', [CashierController::class, 'payPending'], [new AuthMiddleware(['owner', 'kasir', 'barista'])]);

// ---------- Kategori ----------
$router->get('/categories', [CategoryController::class, 'index'], [new AuthMiddleware(['owner'])]);
$router->get('/categories/create', [CategoryController::class, 'create'], [new AuthMiddleware(['owner'])]);
$router->post('/categories', [CategoryController::class, 'store'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->get('/categories/{id}/edit', [CategoryController::class, 'edit'], [new AuthMiddleware(['owner'])]);
$router->post('/categories/{id}', [CategoryController::class, 'update'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/categories/{id}/delete', [CategoryController::class, 'destroy'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);

// ---------- Meja & QR Self-Order ----------
$router->get('/tables', [TableController::class, 'index'], [new AuthMiddleware(['owner'])]);
$router->post('/tables', [TableController::class, 'store'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/tables/{id}', [TableController::class, 'update'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/tables/{id}/delete', [TableController::class, 'destroy'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/tables/{id}/qr/regenerate', [TableController::class, 'regenerateQr'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->get('/tables/qr', [TableController::class, 'qrAll'], [new AuthMiddleware(['owner'])]);
$router->get('/tables/{id}/qr', [TableController::class, 'qrTable'], [new AuthMiddleware(['owner'])]);

// ---------- KDS (Kitchen Display System) ----------
$router->get('/kds', [KdsController::class, 'index'], [new AuthMiddleware(['owner', 'kasir', 'barista']), new SubscriptionMiddleware('subscription'), new FeatureMiddleware('KDS')]);
$router->get('/kds/{station}', [KdsController::class, 'index'], [new AuthMiddleware(['owner', 'kasir', 'barista']), new SubscriptionMiddleware('subscription'), new FeatureMiddleware('KDS')]);
$router->get('/kds/feed/{station}', [KdsController::class, 'feed'], [new AuthMiddleware(['owner', 'kasir', 'barista']), new SubscriptionMiddleware('subscription'), new FeatureMiddleware('KDS')]);
$router->post('/kds/status', [KdsController::class, 'updateStatus'], [new AuthMiddleware(['owner', 'kasir', 'barista']), new CsrfMiddleware(), new SubscriptionMiddleware('subscription'), new FeatureMiddleware('KDS')]);

// ---------- Settings / Permissions ----------
$router->get('/settings/permissions', [PermissionController::class, 'index'], [new AuthMiddleware(['owner'])]);
$router->post('/settings/permissions', [PermissionController::class, 'updatePermissions'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);
$router->post('/settings/permissions/pin/{id}', [PermissionController::class, 'updatePin'], [new AuthMiddleware(['owner']), new CsrfMiddleware()]);

// ---------- Superadmin ----------
$router->get('/admin/tenants', [SuperadminController::class, 'tenants'], [new AuthMiddleware(['superadmin'])]);
$router->post('/admin/tenants/{id}/activate', [SuperadminController::class, 'activateTenant'], [new AuthMiddleware(['superadmin']), new CsrfMiddleware()]);
$router->post('/admin/tenants/{id}/suspend', [SuperadminController::class, 'suspendTenant'], [new AuthMiddleware(['superadmin']), new CsrfMiddleware()]);
