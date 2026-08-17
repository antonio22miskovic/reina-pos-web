<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas Admin (panel Livewire)
|--------------------------------------------------------------------------
| Protegidas con auth:sanctum + middleware role.
*/

Route::middleware(['auth:sanctum', 'role:super_admin|finance|support|viewer'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', function () {
            return view('admin.dashboard');
        })->name('dashboard');

        Route::get('/payments', function () {
            return view('admin.payments');
        })->name('payments.index');

        Route::post('/logout', function () {
            auth()->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/login');
        })->name('logout');
    });