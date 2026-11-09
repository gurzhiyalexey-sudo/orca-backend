<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicRecipeController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\RecipeController as AdminRecipeController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/recipes', [PublicRecipeController::class, 'index']);
Route::get('/recipes/{slug}', [PublicRecipeController::class, 'show']);

// POST /api/recipes must return 405 Method Not Allowed
Route::match(['POST', 'PUT', 'PATCH', 'DELETE'], '/recipes', function () {
    return response()->json([
        'message' => 'Метод не разрешен',
    ], 405);
});

/*
|--------------------------------------------------------------------------
| Admin Auth Routes
|--------------------------------------------------------------------------
*/

Route::post('/admin/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Admin Routes (Sanctum + is_admin check)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/recipes', [AdminRecipeController::class, 'index']);
    Route::get('/recipes/{slug}', [AdminRecipeController::class, 'show']);
    Route::post('/recipes', [AdminRecipeController::class, 'store']);
    Route::put('/recipes/{slug}', [AdminRecipeController::class, 'update']);
    Route::delete('/recipes/{slug}', [AdminRecipeController::class, 'destroy']);
});

