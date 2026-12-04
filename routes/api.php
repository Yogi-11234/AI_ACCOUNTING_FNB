<?php

use App\Http\Controllers\Api\OutletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('outlets', OutletController::class);
});
