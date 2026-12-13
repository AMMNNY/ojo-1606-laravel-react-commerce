<?php

use Illuminate\Support\Facades\Route;

Route::view('/{section?}', 'shopdesk')
    ->whereIn('section', ['users', 'categories', 'products', 'orders', 'order-items']);
