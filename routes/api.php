<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderItemController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class);
Route::apiResources([
    'users' => UserController::class,
    'categories' => CategoryController::class,
    'products' => ProductController::class,
    'orders' => OrderController::class,
    'order-items' => OrderItemController::class,
]);
