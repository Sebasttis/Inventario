<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\LogoutController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\Auth\RegisterController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Admin\StockReingresoController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// 🏠 RUTA RAÍZ
Route::get('/', function () {
    return view('admin.auth.login');
});

// ⭐ RUTAS PÚBLICAS PARA CÓDIGOS QR (SIN AUTENTICACIÓN) ⭐
Route::prefix('qr')->group(function () {
    Route::get('lote/{batch_number}', [PurchaseController::class, 'showQR'])
         ->name('qr.lote.show');
    
    Route::get('data/{batch_number}', [PurchaseController::class, 'getQRData'])
         ->name('qr.lote.data');
});
// ✅ Ruta alternativa para compatibilidad con el PDF
Route::get('purchases/qr/{batch_number}', [PurchaseController::class, 'showQR'])
     ->name('purchases.qr.show');
// 🔐 RUTAS DE AUTENTICACIÓN (GUEST)
Route::middleware(['guest'])->prefix('admin')->group(function () {
    Route::get('', [DashboardController::class, 'Index']);
    Route::get('login', [LoginController::class, 'index'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
    Route::get('register', [RegisterController::class, 'index'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);
    Route::get('forgot-password', [ForgotPasswordController::class, 'index'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'requestEmail']);
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'index'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'resetPassword'])->name('password.update');
});

// 🔒 RUTAS PROTEGIDAS (AUTENTICADAS)
Route::middleware(['auth'])->prefix('admin')->group(function(){
    
    // ========================================
    // 📊 DASHBOARD Y PERFIL
    // ========================================
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('', [DashboardController::class, 'Index']);
    Route::get('notification', [NotificationController::class, 'markAsRead'])->name('mark-as-read');
    Route::get('notification-read', [NotificationController::class, 'read'])->name('read');
    Route::get('profile', [UserController::class, 'profile'])->name('profile');
    Route::post('profile/{user}', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::put('profile/update-password/{user}', [UserController::class, 'updatePassword'])->name('update-password');
    Route::post('logout', [LogoutController::class, 'index'])->name('logout');

    // ========================================
    // 👥 USUARIOS, ROLES Y PERMISOS
    // ========================================
    Route::resource('users', UserController::class);
    Route::resource('permissions', PermissionController::class)->only(['index', 'store', 'destroy']);
    Route::put('permission', [PermissionController::class, 'update'])->name('permissions.update');
    Route::resource('roles', RoleController::class);

    // ========================================
    // 🏢 PROVEEDORES Y CATEGORÍAS
    // ========================================
    Route::resource('suppliers', SupplierController::class);
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'destroy']);
    Route::put('categories', [CategoryController::class, 'update'])->name('categories.update');

    // ========================================
    // 📦 COMPRAS (PURCHASES)
    // ========================================
    Route::resource('purchases', PurchaseController::class)->except('show');
    
    // Reportes de compras
    Route::get('purchases/reports', [PurchaseController::class, 'reports'])->name('purchases.report');
    Route::post('purchases/reports', [PurchaseController::class, 'generateReport']);
    
    // ⭐ Rutas específicas de QR y lotes (ANTES del resource)
    Route::get('purchases/qr-mass-generation', [PurchaseController::class, 'qrMassGeneration'])
         ->name('purchases.qr-mass-generation');
    
    Route::get('purchases/category/{categoryId}/purchases', [PurchaseController::class, 'getPurchasesByCategory'])
         ->name('purchases.category.purchases');
    
    Route::post('purchases/qr/download-pdf', [PurchaseController::class, 'downloadQRsPDF'])
         ->name('purchases.qr.download-pdf');
    
    Route::get('purchases/batch-details/{batchNumber}', [PurchaseController::class, 'getBatchDetails'])
        ->name('purchases.batch-details');
    
    Route::get('purchases/generate-qr/{batchNumber}', [PurchaseController::class, 'generateQR'])
        ->name('purchases.generate-qr');
    
    Route::get('purchases/qr/{batch}', [PurchaseController::class, 'qrView'])
        ->name('purchases.qr-view');

    // ========================================
    // 📥 STOCK REINGRESOS
    // ========================================
    Route::resource('stock-reingresos', StockReingresoController::class)->except(['show', 'edit', 'update']);
    Route::get('stock-reingresos/product-info/{purchase}', [StockReingresoController::class, 'getProductInfo'])
         ->name('stock-reingresos.get-product-info');

    // ========================================
    // 🏷️ PRODUCTOS
    // ========================================
    // Rutas específicas ANTES del resource
    Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
    Route::get('products/outstock', [ProductController::class, 'outstock'])->name('outstock');
    Route::get('products/expired', [ProductController::class, 'expired'])->name('expired');
    Route::resource('products', ProductController::class)->except('show');

    // ========================================
    // 💰 VENTAS (SALES)
    // ========================================
     // Reportes
    Route::get('sales/reports', [SaleController::class, 'reports'])->name('sales.report');
    Route::post('sales/reports', [SaleController::class, 'generateReport']);
    
    // Facturas
    Route::get('sales/{id}/invoice', [SaleController::class, 'generateInvoice'])->name('sales.invoice');
    Route::get('sales/invoice/{sale_group_id}', [SaleController::class, 'invoiceGroup'])->name('sales.invoice-group');
    
    // ✅ ELIMINAR VENTA INDIVIDUAL (AJAX)
    Route::delete('sales/delete-individual', [SaleController::class, 'destroy'])
         ->name('sales.destroy');
    
    // ✅ ELIMINAR GRUPO COMPLETO (AJAX)
    Route::delete('sales/delete-group', [SaleController::class, 'destroyGroup'])
         ->name('sales.destroy-group');
    
    // Operaciones especiales
    Route::post('sales/repair-groups', [SaleController::class, 'repairSaleGroups'])
         ->name('sales.repair-groups');
    
    Route::put('sales/update-group/{saleGroupId}', [SaleController::class, 'updateGroup'])
         ->name('sales.update-group');
    
    // ⭐ Resource DESPUÉS de las rutas específicas
    Route::resource('sales', SaleController::class)->except(['show', 'destroy']);
    // ========================================
    // 💾 BACKUPS Y CONFIGURACIÓN
    // ========================================
    Route::get('backup', [BackupController::class, 'index'])->name('backup.index');
    Route::put('backup/create', [BackupController::class, 'create'])->name('backup.store');
    Route::get('backup/download/{file_name?}', [BackupController::class, 'download'])->name('backup.download');
    Route::delete('backup/delete/{file_name?}', [BackupController::class, 'destroy'])->where('file_name', '(.*)')->name('backup.destroy');
    Route::get('settings', [SettingController::class, 'index'])->name('settings');
});

// ========================================
// 👤 CLIENTES (CUSTOMERS)
// ========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/add-customer', function () {
        return view('admin.add_customer');
    })->name('add.customer');
    
    Route::post('/insert-customer', [CustomerController::class, 'store'])->name('insert.customer');
    Route::get('/all-customers', [CustomerController::class, 'customersData'])->name('all.customers');
    Route::get('/edit-customer/{id}', [CustomerController::class, 'edit'])->name('edit.customer');
    Route::post('/update-customer/{id}', [CustomerController::class, 'update'])->name('update.customer');
    Route::delete('/delete-customer/{id}', [CustomerController::class, 'delete'])->name('delete.customer');
    Route::post('/delete-customer/{id}', [CustomerController::class, 'destroy']);
});

// ========================================
// 🏷️ PRODUCTOS (RUTAS ADICIONALES)
// ========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/add-product', function () {
        return view('Admin.add_product');
    })->name('add.product');
    
    Route::post('/insert-product', [ProductController::class, 'store']);
    Route::get('/all-product', [ProductController::class, 'allProduct'])->name('all.product');
    Route::get('/available-products', [ProductController::class, 'availableProducts'])->name('available.products');
    Route::get('/purchase-products/{id}', [ProductController::class, 'purchaseData']);
    Route::post('/insert-purchase-products', [ProductController::class, 'storePurchase']);
    Route::get('edit-product/{id}', [ProductController::class, 'edit'])->name('edit.product');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])
        ->name('products.destroy')
        ->middleware(['can:destroy-product']);
    Route::put('/update-product/{id}', [ProductController::class, 'update'])->name('update.product');
    Route::get('/add-order', [ProductController::class, 'addOrderForm'])->name('add.order');
    Route::post('/insert-new-order', [ProductController::class, 'insertNewOrder'])->name('insert.order');
});

// ========================================
// 📄 FACTURAS (INVOICES) - SI EXISTEN
// ========================================
// Descomenta si tienes InvoiceController
/*
Route::middleware(['auth'])->group(function () {
    Route::get('/add-invoice/{id}', [InvoiceController::class, 'formData']);
    Route::get('/new-invoice', [InvoiceController::class, 'newformData'])->name('new.invoice');
    Route::post('/insert-invoice', [InvoiceController::class, 'store']);
    Route::get('/invoice-details', function () {
        return view('Admin.invoice_details');
    })->name('invoice.details');
    Route::get('/all-invoice', [InvoiceController::class, 'allInvoices'])->name('all.invoices');
    Route::get('/sold-products', [InvoiceController::class, 'soldProducts'])->name('sold.products');
});
*/

// ========================================
// 📦 ÓRDENES (ORDERS) - SI EXISTEN
// ========================================
// Descomenta si tienes OrderController
/*
Route::middleware(['auth'])->group(function () {
    Route::get('/add-order/{name}', [ProductController::class, 'formData'])->name('add.order');
    Route::post('/insert-order', [OrderController::class, 'store']);
    Route::get('/all-orders', [OrderController::class, 'ordersData'])->name('all.orders');
    Route::get('/pending-orders', [OrderController::class, 'pendingOrders'])->name('pending.orders');
    Route::get('/delivered-orders', [OrderController::class, 'deliveredOrders'])->name('delivered.orders');
    Route::get('/new-order', [OrderController::class, 'newformData'])->name('new.order');
    Route::post('/insert-new-order', [OrderController::class, 'newStore']);
});
*/
