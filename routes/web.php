<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WebhookController;

// Public routes
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Projects
    Route::resource('projects', ProjectController::class);
    
    // Reports
    Route::get('/projects/{project}/report', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/projects/{project}/report/pdf', [ReportController::class, 'exportPdf'])->name('reports.exportPdf');
    
    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/rules', [SettingsController::class, 'storeRule'])->name('settings.storeRule');
    Route::put('/settings/rules/{rule}', [SettingsController::class, 'updateRule'])->name('settings.updateRule');
    Route::delete('/settings/rules/{rule}', [SettingsController::class, 'deleteRule'])->name('settings.deleteRule');
});

// Webhook route (no auth required, uses token)
Route::post('/webhook/analyze', [WebhookController::class, 'handle'])->name('webhook.analyze');