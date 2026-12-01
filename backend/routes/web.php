<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name', 'Car Rental'),
        'message' => 'Car Rental API is running.',
        'frontend_url' => env('FRONTEND_URL', 'http://127.0.0.1:5173'),
    ]);
});
