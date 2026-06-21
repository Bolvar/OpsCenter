<?php

use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentWebController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('projects', ProjectController::class);

    Route::get('/projects/{project}/api-keys', [ApiKeyController::class, 'index'])->name('projects.api-keys.index');
    Route::post('/projects/{project}/api-keys', [ApiKeyController::class, 'store'])->name('projects.api-keys.store');
    Route::delete('/projects/{project}/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('projects.api-keys.destroy');

    Route::get('/incidents', [IncidentWebController::class, 'index'])->name('incidents.index');
    Route::get('/incidents/{incident}', [IncidentWebController::class, 'show'])->name('incidents.show');
    Route::patch('/incidents/{incident}/status', [IncidentWebController::class, 'updateStatus'])->name('incidents.update-status');
    Route::post('/incidents/{incident}/retry-analysis', [IncidentWebController::class, 'retryAnalysis'])->name('incidents.retry-analysis');
    Route::post('/incidents/{incident}/retry-autofix', [IncidentWebController::class, 'retryAutofix'])->name('incidents.retry-autofix');
});
