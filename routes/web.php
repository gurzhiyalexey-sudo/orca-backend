<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'ORCA Recipe API',
        'version' => '1.0.0',
        'status' => 'operational',
    ]);
});

