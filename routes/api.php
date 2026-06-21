<?php

use App\Http\Controllers\Api\IncidentController as ApiIncidentController;
use App\Http\Middleware\AuthenticateProjectApiKey;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware([
    AuthenticateProjectApiKey::class,
    'throttle:api-incidents',
])->group(function () {
    Route::post('/incidents', [ApiIncidentController::class, 'store']);
});
