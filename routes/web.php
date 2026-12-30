<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Shop
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [CategoryController::class, 'index'])->name('shop.index');
Route::get('/category/{category:slug}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/product/{product:slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/product/{product:slug}/reviews', [ProductController::class, 'storeReview'])
    ->middleware('auth')
    ->name('product.reviews.store');

/*
|--------------------------------------------------------------------------
| Cart
|--------------------------------------------------------------------------
*/

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/discount', [CartController::class, 'applyDiscount'])->name('cart.discount');
Route::post('/cart/discount/remove', [CartController::class, 'removeDiscount'])->name('cart.discount.remove');

/*
|--------------------------------------------------------------------------
| Checkout and orders
|--------------------------------------------------------------------------
*/

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/order/thank-you/{order:order_number}', [OrderController::class, 'thankYou'])->name('order.thankyou');

Route::middleware('auth')->group(function () {
    Route::get('/account/orders', [OrderController::class, 'index'])->name('account.orders');
    Route::get('/account/orders/{order:order_number}', [OrderController::class, 'show'])->name('account.orders.show');
});

/*
|--------------------------------------------------------------------------
| Sign in and registration
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Staff admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [Staff\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [Staff\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Staff\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/status', [Staff\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::get('/products', [Staff\ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}/edit', [Staff\ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [Staff\ProductController::class, 'update'])->name('products.update');
    Route::get('/discounts', [Staff\DiscountController::class, 'index'])->name('discounts.index');
    Route::post('/discounts', [Staff\DiscountController::class, 'store'])->name('discounts.store');
    Route::put('/discounts/{discount}', [Staff\DiscountController::class, 'update'])->name('discounts.update');
    Route::get('/mails', [Staff\MailController::class, 'index'])->name('mails.index');
});
