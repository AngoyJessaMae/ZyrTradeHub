<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'categories' => \App\Models\Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('name')->get(),
        'products' => \App\Models\Product::query()->with(['vendor', 'inventory', 'unit'])->where('status', 'active')->whereHas('vendor', fn ($q) => $q->where('status', 'approved'))->orderByDesc('is_featured')->orderBy('name')->limit(6)->get(),
        'vendors' => \App\Models\VendorProfile::query()->where('status', 'approved')->with('user')->orderBy('business_name')->limit(4)->get(),
    ]);
});

Route::get('/marketplace', [App\Http\Controllers\MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/api/catalog', [App\Http\Controllers\MarketplaceController::class, 'catalog'])->name('catalog.index');
Route::get('/products/{slug}', [App\Http\Controllers\MarketplaceController::class, 'product'])->name('products.show');
Route::get('/vendors/{slug}', [App\Http\Controllers\MarketplaceController::class, 'vendor'])->name('vendors.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [App\Http\Controllers\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [App\Http\Controllers\AuthController::class, 'login'])->middleware('rate.limit:login')->name('login.store');
    Route::get('/register/customer', [App\Http\Controllers\AuthController::class, 'showCustomerRegister'])->name('register.customer');
    Route::post('/register/customer', [App\Http\Controllers\AuthController::class, 'registerCustomer'])->middleware('rate.limit:registration')->name('register.customer.store');
    Route::get('/register/vendor', [App\Http\Controllers\AuthController::class, 'showVendorRegister'])->name('register.vendor');
    Route::post('/register/vendor', [App\Http\Controllers\AuthController::class, 'registerVendor'])->middleware('rate.limit:registration')->name('register.vendor.store');
    Route::get('/forgot-password', [App\Http\Controllers\AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [App\Http\Controllers\AuthController::class, 'sendResetLink'])->middleware('rate.limit:password_reset')->name('password.email');
    Route::get('/reset-password/{token}', [App\Http\Controllers\AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [App\Http\Controllers\AuthController::class, 'resetPassword'])->middleware('rate.limit:password_reset')->name('password.update');
});

Route::post('/logout', [App\Http\Controllers\AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth','account.active'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [App\Http\Controllers\ProfileController::class, 'password'])->middleware('rate.limit:business_mutation')->name('profile.password');
    Route::get('/vendor/application', [App\Http\Controllers\DashboardController::class, 'application'])->middleware('role:vendor')->name('vendor.application');
    Route::get('/cart', [App\Http\Controllers\CartController::class, 'entry'])->name('cart.index');
    Route::put('/cart', [App\Http\Controllers\CartController::class, 'put'])->name('cart.put');
});
Route::middleware(['auth','account.active','role:customer'])->prefix('api/cart')->name('cart.')->group(function () {
    Route::get('/', [App\Http\Controllers\CartController::class, 'index'])->name('show')->block(10, 10);
    Route::post('/items', [App\Http\Controllers\CartController::class, 'add'])->name('items.store')->block(10, 10);
    Route::patch('/items/{productId}', [App\Http\Controllers\CartController::class, 'update'])->whereNumber('productId')->name('items.update')->block(10, 10);
    Route::patch('/items', [App\Http\Controllers\CartController::class, 'updateMany'])->name('items.update-many')->block(10, 10);
    Route::delete('/items/{productId}', [App\Http\Controllers\CartController::class, 'remove'])->whereNumber('productId')->name('items.destroy')->block(10, 10);
    Route::delete('/', [App\Http\Controllers\CartController::class, 'clear'])->name('clear')->block(10, 10);
});
Route::middleware(['auth','account.active','role:customer'])->group(function () {
    Route::get('/checkout', [App\Http\Controllers\CheckoutController::class, 'page'])->name('checkout.index');
    Route::get('/api/checkout/quote', [App\Http\Controllers\CheckoutController::class, 'quote'])->middleware('rate.limit:checkout_quote')->name('checkout.quote');
    Route::post('/api/checkout/quote', [App\Http\Controllers\CheckoutController::class, 'quote'])->middleware('rate.limit:checkout_quote');
    Route::post('/api/checkout', [App\Http\Controllers\CheckoutController::class, 'store'])->middleware('rate.limit:checkout')->name('checkout.store');
    Route::get('/orders/{order}/success', [App\Http\Controllers\CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/orders', [App\Http\Controllers\CustomerOrderController::class, 'index'])->name('customer.orders');
    Route::post('/orders/{order}/cancel', App\Http\Controllers\OrderCancellationController::class)->middleware('rate.limit:business_mutation')->name('orders.cancel');
    Route::get('/payments/{payment}', [App\Http\Controllers\PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/proof', [App\Http\Controllers\PaymentController::class, 'submit'])->middleware('rate.limit:payment_proof')->name('payments.proof.store');
    Route::get('/payments/{payment}/proof/{submission}', [App\Http\Controllers\PaymentController::class, 'proof'])->name('payments.proof.show');
});
Route::get('/admin/dashboard', [App\Http\Controllers\AdminMarketplaceController::class, 'dashboard'])->middleware(['auth','account.active','role:administrator'])->name('admin.legacy-dashboard');
Route::middleware(['auth','account.active','role:administrator'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/audit-logs', [App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/{auditLog}', [App\Http\Controllers\AuditLogController::class, 'show'])->whereNumber('auditLog')->name('audit-logs.show');
    Route::get('/', [App\Http\Controllers\AdminMarketplaceController::class, 'dashboard'])->name('dashboard');
    Route::get('/vendors', [App\Http\Controllers\AdminMarketplaceController::class, 'vendors'])->name('vendors.index');
    Route::get('/vendors/{vendor}', [App\Http\Controllers\AdminMarketplaceController::class, 'vendor'])->name('vendors.show');
    Route::post('/vendors/{vendor}/approve', [App\Http\Controllers\AdminMarketplaceController::class, 'approveVendor'])->middleware('rate.limit:admin_mutation')->name('vendors.approve');
    Route::post('/vendors/{vendor}/reject', [App\Http\Controllers\AdminMarketplaceController::class, 'rejectVendor'])->middleware('rate.limit:admin_mutation')->name('vendors.reject');
    Route::post('/vendors/{vendor}/suspend', [App\Http\Controllers\AdminMarketplaceController::class, 'suspendVendor'])->middleware('rate.limit:admin_mutation')->name('vendors.suspend');
    Route::post('/vendors/{vendor}/reactivate', [App\Http\Controllers\AdminMarketplaceController::class, 'reactivateVendor'])->middleware('rate.limit:admin_mutation')->name('vendors.reactivate');
    Route::get('/customers', [App\Http\Controllers\AdminMarketplaceController::class, 'customers'])->name('customers.index');
    Route::post('/customers/{user}/status', [App\Http\Controllers\AdminMarketplaceController::class, 'customerStatus'])->middleware('rate.limit:admin_mutation')->name('customers.status');
    Route::get('/taxonomy', [App\Http\Controllers\AdminMarketplaceController::class, 'taxonomy'])->name('taxonomy.index');
    Route::post('/categories', [App\Http\Controllers\AdminMarketplaceController::class, 'categoryStore'])->middleware('rate.limit:admin_mutation')->name('categories.store');
    Route::put('/categories/{category}', [App\Http\Controllers\AdminMarketplaceController::class, 'categoryUpdate'])->middleware('rate.limit:admin_mutation')->name('categories.update');
    Route::post('/categories/{category}/archive', [App\Http\Controllers\AdminMarketplaceController::class, 'categoryArchive'])->middleware('rate.limit:admin_mutation')->name('categories.archive');
    Route::post('/units', [App\Http\Controllers\AdminMarketplaceController::class, 'unitStore'])->middleware('rate.limit:admin_mutation')->name('units.store');
    Route::put('/units/{unit}', [App\Http\Controllers\AdminMarketplaceController::class, 'unitUpdate'])->middleware('rate.limit:admin_mutation')->name('units.update');
    Route::post('/units/{unit}/archive', [App\Http\Controllers\AdminMarketplaceController::class, 'unitArchive'])->middleware('rate.limit:admin_mutation')->name('units.archive');
    Route::get('/products', [App\Http\Controllers\AdminMarketplaceController::class, 'products'])->name('products.index');
    Route::post('/products/{product}/moderate', [App\Http\Controllers\AdminMarketplaceController::class, 'moderateProduct'])->middleware('rate.limit:admin_mutation')->name('products.moderate');
    Route::get('/orders', [App\Http\Controllers\AdminMarketplaceController::class, 'orders'])->name('orders.index');
    Route::get('/payments', [App\Http\Controllers\AdminMarketplaceController::class, 'payments'])->name('payments.index');
});
Route::get('/customer/dashboard', [App\Http\Controllers\DashboardController::class, 'customer'])->middleware(['auth','account.active','role:customer'])->name('customer.dashboard');
Route::get('/vendor/dashboard', [App\Http\Controllers\DashboardController::class, 'vendor'])->middleware(['auth','account.active','role:vendor','vendor.approved'])->name('vendor.dashboard');
Route::get('/api/vendor/analytics', [App\Http\Controllers\AnalyticsController::class, 'vendor'])->middleware(['auth','account.active','role:vendor','vendor.approved'])->name('analytics.vendor');
Route::get('/api/admin/analytics', [App\Http\Controllers\AnalyticsController::class, 'admin'])->middleware(['auth','account.active','role:administrator'])->name('analytics.admin');
Route::middleware(['auth','account.active'])->group(function () {
    Route::get('/api/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/api/notifications/{notification}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->whereUuid('notification')->name('notifications.read');
});
Route::middleware(['auth','account.active','role:vendor','vendor.approved'])->group(function () {
    Route::get('/vendor/reports', [App\Http\Controllers\ReportController::class, 'vendorPage'])->name('reports.vendor');
    Route::get('/api/vendor/reports/{type}', [App\Http\Controllers\ReportController::class, 'data'])->middleware('rate.limit:reports')->name('reports.vendor.data');
    Route::get('/vendor/reports/{type}.csv', [App\Http\Controllers\ReportController::class, 'csv'])->middleware('rate.limit:reports')->name('reports.vendor.csv');
    Route::get('/vendor/reports/{type}.pdf', [App\Http\Controllers\ReportController::class, 'pdf'])->middleware('rate.limit:reports')->name('reports.vendor.pdf');
});
Route::middleware(['auth','account.active','role:administrator'])->group(function () {
    Route::get('/admin/reports', [App\Http\Controllers\ReportController::class, 'adminPage'])->name('reports.admin');
    Route::get('/api/admin/reports/{type}', [App\Http\Controllers\ReportController::class, 'data'])->middleware('rate.limit:reports')->name('reports.admin.data');
    Route::get('/admin/reports/{type}.csv', [App\Http\Controllers\ReportController::class, 'csv'])->middleware('rate.limit:reports')->name('reports.admin.csv');
    Route::get('/admin/reports/{type}.pdf', [App\Http\Controllers\ReportController::class, 'pdf'])->middleware('rate.limit:reports')->name('reports.admin.pdf');
});

Route::middleware(['auth','account.active','role:vendor','vendor.approved'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::resource('products', App\Http\Controllers\VendorProductController::class)->except(['destroy']);
    Route::post('products/{product}/publish', [App\Http\Controllers\VendorProductController::class, 'publish'])->name('products.publish');
    Route::post('products/{product}/archive', [App\Http\Controllers\VendorProductController::class, 'archive'])->middleware('rate.limit:business_mutation')->name('products.archive');
    Route::post('products/{product}/images', [App\Http\Controllers\VendorProductController::class, 'uploadImage'])->middleware('rate.limit:business_mutation')->name('products.images.store');
    Route::delete('product-images/{image}', [App\Http\Controllers\VendorProductController::class, 'removeImage'])->middleware('rate.limit:business_mutation')->name('products.images.destroy');
    Route::post('product-images/{image}/primary', [App\Http\Controllers\VendorProductController::class, 'primaryImage'])->middleware('rate.limit:business_mutation')->name('products.images.primary');
    Route::get('inventory', [App\Http\Controllers\VendorInventoryController::class, 'index'])->name('inventory.index');
    Route::post('inventory/{inventory}/adjust', [App\Http\Controllers\VendorInventoryController::class, 'adjust'])->middleware('rate.limit:business_mutation')->name('inventory.adjust');
    Route::get('settings', [App\Http\Controllers\VendorSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [App\Http\Controllers\VendorSettingsController::class, 'update'])->middleware('rate.limit:business_mutation')->name('settings.update');
    Route::post('settings/payment-methods', [App\Http\Controllers\VendorSettingsController::class, 'storePaymentMethod'])->middleware('rate.limit:business_mutation')->name('settings.payment-methods.store');
    Route::get('orders', [App\Http\Controllers\VendorPaymentController::class, 'orders'])->name('orders.index');
    Route::get('payments', [App\Http\Controllers\VendorPaymentController::class, 'index'])->name('payments.index');
    Route::post('payment-submissions/{submission}/review', [App\Http\Controllers\VendorPaymentController::class, 'review'])->middleware('rate.limit:business_mutation')->name('payments.review');
    Route::get('payment-submissions/{submission}/proof', [App\Http\Controllers\VendorPaymentController::class, 'proof'])->name('payments.proof');
    Route::post('payments/{payment}/collect', [App\Http\Controllers\VendorPaymentController::class, 'collect'])->middleware('rate.limit:business_mutation')->name('payments.collect');
    Route::post('payments/{payment}/refund', [App\Http\Controllers\VendorPaymentController::class, 'refund'])->middleware('rate.limit:business_mutation')->name('payments.refund');
    Route::post('orders/{vendorOrder}/processing', [App\Http\Controllers\VendorPaymentController::class, 'processing'])->middleware('rate.limit:business_mutation')->name('orders.processing');
    Route::post('orders/{vendorOrder}/delivered', [App\Http\Controllers\VendorPaymentController::class, 'delivered'])->middleware('rate.limit:business_mutation')->name('orders.delivered');
});
