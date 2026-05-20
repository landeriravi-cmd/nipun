<?php

use App\Http\Controllers\Api\ApiStatusController;
use App\Http\Controllers\LanguageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (prefix "api" is applied once by bootstrap/app.php — do not
| duplicate "api" inside paths here: "/" => /api, "/health" => /api/health).
|--------------------------------------------------------------------------
*/

Route::get('/', [ApiStatusController::class, 'index']);

Route::middleware(['throttle:health'])->get('/health', [ApiStatusController::class, 'health']);

Route::prefix('languages')->group(function () {
    Route::get('/', [LanguageController::class, 'index']);
    Route::post('/', [LanguageController::class, 'store']);
    Route::get('/export/{name}', [LanguageController::class, 'export']);
    Route::post('/update-key/{name}', [LanguageController::class, 'updateKey']);
    Route::post('/import/{name}', [LanguageController::class, 'import']);
    Route::post('/set-default/{name}', [LanguageController::class, 'setDefault']);
});
