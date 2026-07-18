<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'ok',
                'timestamp' => now()->toIso8601String(),
            ],
            'message' => 'Gestion Locative API is running',
        ]);
    });

    Route::middleware('auth:sanctum')->get('/user', function () {
        return request()->user();
    });
});
