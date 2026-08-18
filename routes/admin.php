<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas Admin (panel Livewire)
|--------------------------------------------------------------------------
| Separamos las rutas de 2FA (sin 2FA middleware) del resto del panel.
*/

// Rutas 2FA — accesibles sin haber confirmado 2FA en esta sesión.
Route::middleware(['auth:sanctum', 'role:super_admin|finance|support|viewer'])
    ->prefix('admin/2fa')
    ->name('admin.two-factor.')
    ->group(function () {
        Route::get('/enable', \App\Livewire\Admin\TwoFactor\EnableTwoFactor::class)->name('enable');
        Route::get('/confirm', \App\Livewire\Admin\TwoFactor\ConfirmTwoFactor::class)->name('confirm');
    });

// Panel admin — protegido con auth + role + 2FA confirmado.
Route::middleware(['auth:sanctum', 'role:super_admin|finance|support|viewer', '2fa.confirmed'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', function () {
            return view('admin.dashboard');
        })->name('dashboard');

        Route::get('/payments', function () {
            return view('admin.payments');
        })->name('payments.index');

        // Placeholders Fase 6 — se completan en próximos commits de esta fase.
        Route::view('/users', 'admin.users.index')->name('users.index');
        Route::get('/users/{user}', function (\App\Models\User $user) {
            return view('admin.users.show', compact('user'));
        })->name('users.show');
        Route::view('/licenses', 'admin.placeholder')->name('licenses.index');
        Route::view('/orders', 'admin.placeholder')->name('orders.index');
        Route::view('/transactions', 'admin.placeholder')->name('transactions.index');
        Route::view('/audit', 'admin.placeholder')->name('audit.index');
        Route::view('/funnel', 'admin.placeholder')->name('funnel.index');

        Route::post('/logout', function () {
            auth()->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/login');
        })->name('logout');
    });