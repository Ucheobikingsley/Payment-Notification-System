<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Test route to verify routing is working
Route::get('/test', function () {
    return 'Routing is working!';
});

// Simple login test route
Route::get('/login-test', function () {
    return Inertia::render('auth/Login', [
        'canResetPassword' => false,
        'status' => null,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/settings', function () {
    return Inertia::render('Settings/Layout');
})->middleware(['auth', 'verified'])->name('settings');

// Logout route
Route::post('/logout', function () {
    auth()->logout();
    return redirect()->route('login');
})->middleware('auth')->name('logout');

// CSRF token route for AJAX requests
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
})->middleware('auth');

// Broadcasting routes for WebSocket authentication
Broadcast::routes(['middleware' => ['web', 'auth']]);

// Debug route to test broadcasting authentication
Route::post('/test-broadcasting-auth', function () {
    return response()->json([
        'message' => 'Broadcasting auth test successful',
        'user' => auth()->user() ? auth()->user()->id : 'Not authenticated',
        'csrf_token' => csrf_token(),
        'session_id' => session()->getId(),
    ]);
})->middleware(['web', 'auth']);

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
