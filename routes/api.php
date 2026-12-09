<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;


Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/categorie', [CategorieController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/categorie', [CategorieController::class, 'store']);
    Route::put('/categorie/{id}', [CategorieController::class, 'update']);
    Route::delete('/categorie/{id}', [CategorieController::class, 'destroy']);   
    Route::apiResource('event', EventController::class);
    Route::post('/event/{event}/registration', [RegistrationController::class, 'store']);
    Route::delete('/event/{event}/registration', [RegistrationController::class, 'destroy']);
});