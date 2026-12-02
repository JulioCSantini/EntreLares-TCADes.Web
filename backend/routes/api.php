<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('role:CADASTRADO,VENDEDOR,VISTORIADOR,ADMINISTRADOR')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);

        Route::get('/pets', [PetController::class, 'index']);
        Route::get('/product-categories', [ProductController::class, 'categories']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{product}', [ProductController::class, 'show']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    });

    Route::middleware('role:CADASTRADO')->group(function () {
        Route::post('/pets', [PetController::class, 'store']);
        Route::post('/pets/{pet}/adopt', [PetController::class, 'adopt']);
        Route::get('/cart', [CartController::class, 'show']);
        Route::post('/cart/products/{product}', [CartController::class, 'add']);
        Route::put('/cart/items/{item}', [CartController::class, 'update']);
        Route::delete('/cart/items/{item}', [CartController::class, 'destroy']);
        Route::post('/checkout', [OrderController::class, 'checkout']);
        Route::get('/orders/mine', [OrderController::class, 'mine']);
        Route::get('/coupons', [CouponController::class, 'index']);
        Route::post('/coupons/{coupon}/exchange', [CouponController::class, 'exchange']);
    });

    Route::middleware('role:VENDEDOR')->group(function () {
        Route::get('/seller/products', [ProductController::class, 'sellerProducts']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::get('/seller/orders', [OrderController::class, 'seller']);
        Route::put('/seller/order-items/{item}/decide', [OrderController::class, 'decide']);
    });

    Route::middleware('role:VISTORIADOR')->group(function () {
        Route::post('/reports', [ReportController::class, 'store']);
        Route::get('/inspector/reports', [ReportController::class, 'mine']);
        Route::get('/inspector/users', [UserController::class, 'index']);
    });

    Route::middleware('role:ADMINISTRADOR')->group(function () {
        Route::get('/admin/users', [UserController::class, 'index']);
        Route::post('/admin/users', [UserController::class, 'storeManaged']);
        Route::put('/admin/users/{user}', [UserController::class, 'updateManaged']);
        Route::get('/admin/products', [ProductController::class, 'adminIndex']);
        Route::put('/admin/products/{product}', [ProductController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
        Route::put('/pets/{pet}', [PetController::class, 'update']);
        Route::delete('/pets/{pet}', [PetController::class, 'destroy']);
        Route::get('/reports', [ReportController::class, 'index']);
        Route::put('/reports/{report}/resolve', [ReportController::class, 'resolve']);
    });
});
