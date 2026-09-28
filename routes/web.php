<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequirementTemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Profile & Notifications Settings
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::put('/', [ProfileController::class, 'updateProfile'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        Route::put('/channels', [ProfileController::class, 'updateChannels'])->name('channels');
        Route::post('/test-channel', [ProfileController::class, 'testChannel'])->name('test-channel');
    });

    // Partners Management
    Route::resource('partners', PartnerController::class);

    // Departments (Unit Kerja) Management
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    });

    // Requirement Templates Management
    Route::get('/templates', [RequirementTemplateController::class, 'index'])->name('templates.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/templates', [RequirementTemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{template}', [RequirementTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [RequirementTemplateController::class, 'destroy'])->name('templates.destroy');
    });

    // Admin Users Management (Role Admin Only)
    Route::middleware('role:admin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Agreements Stubs for upcoming stages
    Route::prefix('agreements')->name('agreements.')->group(function () {
        Route::get('/process', function () { return view('dashboard'); })->name('process');
        Route::get('/active', function () { return view('dashboard'); })->name('active');
    });

    // System Logs & Settings Stubs
    Route::prefix('logs')->name('logs.')->group(function () {
        Route::get('/activity', function () { return view('dashboard'); })->name('activity');
        Route::get('/notifications', function () { return view('dashboard'); })->name('notifications');
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', function () { return view('dashboard'); })->name('index');
    });

    Route::get('/notifications', function () { return view('dashboard'); })->name('notifications.index');
});
