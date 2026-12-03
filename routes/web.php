<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FlowerController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomisationOptionController;
use App\Http\Controllers\AiBouquetController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [CategoryController::class, 'customerIndex'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/admin/dashboard', function () {
    return view('admin.dashboard');
})->middleware(['auth', 'verified'])->name('admin.dashboard');


Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');


    // =========================
    // Admin 
    // =========================

    Route::get('/admin/categories', [CategoryController::class, 'index'])
        ->name('admin.categories');

    Route::post('/admin/categories', [CategoryController::class, 'store'])
        ->name('admin.categories.store');

    Route::put('/admin/categories/{category}', [CategoryController::class, 'update'])
        ->name('admin.categories.update');

    Route::delete('/admin/categories/{category}', [CategoryController::class, 'destroy'])
        ->name('admin.categories.destroy');

    Route::get('/admin/flowers', [FlowerController::class, 'index'])
        ->name('admin.flowers');

    Route::get('/admin/flowers/category/{categoryId}', [FlowerController::class, 'category'])
        ->name('admin.flowers.category');

    Route::post('/admin/flowers', [FlowerController::class, 'store'])
        ->name('admin.flowers.store');

    Route::put('/admin/flowers/{flower}', [FlowerController::class, 'update'])
        ->name('admin.flowers.update');

    Route::delete('/admin/flowers/{flower}', [FlowerController::class, 'destroy'])
        ->name('admin.flowers.destroy');

    Route::get('/stock', [StockController::class, 'index'])
        ->name('admin.stock');

    // Admin Settings
    Route::get('/admin/settings', function () {
        return view('admin.settings.index');
    })->name('admin.settings');

    // =========================
    // Admin Order Management
    // =========================

    Route::prefix('admin/orders')
        ->name('admin.orders.')
        ->group(function () {

            // Display all orders
            Route::get('/', [
                AdminOrderController::class,
                'index',
            ])->name('index');

            // Verify payment
            Route::post('/{orderId}/payments/{paymentId}/verify', [
                AdminOrderController::class,
                'verifyPayment',
            ])->name('payments.verify');

            // Reject payment
            Route::post('/{orderId}/payments/{paymentId}/reject', [
                AdminOrderController::class,
                'rejectPayment',
            ])->name('payments.reject');

            // Update order fulfilment status
            Route::patch('/{orderId}/status', [
                AdminOrderController::class,
                'updateStatus',
            ])->name('status.update');

            Route::post(
                '/{orderId}/customisations/{customisationId}/review',
                [AdminOrderController::class, 'reviewCustomisation']
            )->name('customisations.review');

            // Approve cancellation request
            Route::post('/{orderId}/cancellation/approve', [
                AdminOrderController::class,
                'approveCancellation',
            ])->name('cancellation.approve');

            // Reject cancellation request
            Route::post('/{orderId}/cancellation/reject', [
                AdminOrderController::class,
                'rejectCancellation',
            ])->name('cancellation.reject');
        });

    // =========================
    // Customer
    // =========================

    // Cart page
    Route::get('/cart', [CartController::class, 'index'])
        ->middleware('verified')
        ->name('cart.index');

    // Add item to cart
    Route::post('/cart/add', [CartController::class, 'add'])
        ->middleware('verified')
        ->name('cart.add');

    // Update cart item quantity
    Route::patch('/cart/{cartItemId}', [CartController::class, 'update'])
        ->middleware('verified')
        ->name('cart.update');

    // Remove cart item
    Route::delete('/cart/{cartItemId}', [CartController::class, 'destroy'])
        ->middleware('verified')
        ->name('cart.destroy');

    // Customer flower pages
    Route::get('/flowers', [FlowerController::class, 'customerIndex'])
        ->middleware('verified')
        ->name('flowers.index');

    Route::get('/flowers/category/{categoryId}', [
        FlowerController::class,
        'customerCategory'
    ])
        ->middleware('verified')
        ->name('flowers.category');

    // Checkout page
    Route::get('/checkout', [CheckoutController::class, 'index'])
        ->middleware('verified')
        ->name('checkout.index');

    Route::get('/checkout/delivery-fee', [
        CheckoutController::class,
        'deliveryFee'
    ])->middleware('verified')->name('checkout.delivery-fee');

    Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])
        ->middleware('verified')
        ->name('checkout.place-order');

    Route::get('/checkout/confirmation/{orderId}', [
        CheckoutController::class,
        'confirmation',
    ])
        ->middleware('verified')
        ->name('checkout.confirmation');

    Route::get('/checkout/{orderId}/receipt', [
        CheckoutController::class,
        'downloadReceipt',
    ])->middleware('verified')->name('checkout.receipt');

    // =========================
    // Admin Customisation
    // =========================

    // Display customisation options
    Route::get('/admin/customisation', [
        CustomisationOptionController::class,
        'index'
    ])->name('admin.customisation.index');

    // Add new customisation option
    Route::post('/admin/customisation', [
        CustomisationOptionController::class,
        'store'
    ])->name('admin.customisation.store');

    Route::put('/admin/customisation/{customisationOption}', [
        CustomisationOptionController::class,
        'update'
    ])->name('admin.customisation.update');

    // Delete customisation option
    Route::delete('/admin/customisation/{customisationOption}', [
        CustomisationOptionController::class,
        'destroy'
    ])->name('admin.customisation.destroy');


    Route::get('/admin/customisation/type/{optionType}', [
        CustomisationOptionController::class,
        'type'
    ])->name('admin.customisation.type');



    // =========================
    // Customer Customisation
    // =========================

    Route::get('/customise', [
        CustomisationOptionController::class,
        'customerIndex'
    ])->name('customise.index');


    Route::post(
        '/cart/custom-bouquet',
        [CartController::class, 'addCustomBouquet']
    )->name('cart.add-custom-bouquet');

    Route::post(
        '/customise/generate-ai',
        [AiBouquetController::class, 'generate']
    )->name('customise.generate-ai');

    // =========================
    // Admin Payment Settings
    // =========================

    Route::get('/admin/settings/payment', [
        PaymentSettingsController::class,
        'index'
    ])->name('admin.settings.payment');

    Route::post('/admin/settings/payment', [
        PaymentSettingsController::class,
        'update'
    ])->name('admin.settings.payment.update');

    // =========================
    // Customer Orders
    // =========================

    Route::get('/my-orders', [OrderController::class, 'index'])
        ->middleware('verified')
        ->name('orders.index');

    Route::post('/my-orders/{orderId}/cancel', [
        OrderController::class,
        'cancel',
    ])
        ->middleware('verified')
        ->name('orders.cancel');


    // Customer bouquet review
    Route::post(
        '/my-orders/{orderId}/customisations/{customisationId}/approve',
        [OrderController::class, 'approveCustomisation']
    )
        ->middleware('verified')
        ->name('orders.customisations.approve');

    Route::post(
        '/my-orders/{orderId}/customisations/{customisationId}/revision',
        [OrderController::class, 'requestRevision']
    )
        ->middleware('verified')
        ->name('orders.customisations.revision');
});


require __DIR__ . '/auth.php';
