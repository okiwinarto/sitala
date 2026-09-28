<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

// Agreements
Route::prefix('agreements')->name('agreements.')->group(function () {
    Route::get('/process', function () { return view('dashboard'); })->name('process');
    Route::get('/active', function () { return view('dashboard'); })->name('active');
});

// Master Data
Route::prefix('partners')->name('partners.')->group(function () {
    Route::get('/', function () { return view('dashboard'); })->name('index');
});

Route::prefix('departments')->name('departments.')->group(function () {
    Route::get('/', function () { return view('dashboard'); })->name('index');
});

Route::prefix('templates')->name('templates.')->group(function () {
    Route::get('/', function () { return view('dashboard'); })->name('index');
});

// Admin System
Route::prefix('users')->name('users.')->group(function () {
    Route::get('/', function () { return view('dashboard'); })->name('index');
});

Route::prefix('logs')->name('logs.')->group(function () {
    Route::get('/activity', function () { return view('dashboard'); })->name('activity');
    Route::get('/notifications', function () { return view('dashboard'); })->name('notifications');
});

Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/', function () { return view('dashboard'); })->name('index');
});

// User Profile & Notifications
Route::get('/notifications', function () { return view('dashboard'); })->name('notifications.index');
Route::get('/profile', function () { return view('dashboard'); })->name('profile.show');
Route::post('/logout', function () { return redirect()->route('dashboard'); })->name('logout');
