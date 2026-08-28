<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas Admin (panel Livewire)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:super_admin|finance|support|viewer'])
    ->prefix('admin/2fa')
    ->name('admin.two-factor.')
    ->group(function () {
        Route::get('/enable',  \App\Livewire\Admin\TwoFactor\EnableTwoFactor::class)->name('enable');
        Route::get('/confirm', \App\Livewire\Admin\TwoFactor\ConfirmTwoFactor::class)->name('confirm');
        Route::get('/regenerate', \App\Livewire\Admin\TwoFactor\RegenerateRecoveryCodes::class)->name('regenerate');
    });

Route::middleware(['auth:sanctum', 'role:super_admin|finance|support|viewer', '2fa.confirmed'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', \App\Livewire\Admin\Dashboard::class)->name('dashboard');

        Route::get('/payments', function () {
            return view('admin.payments');
        })->name('payments.index');

        // Users
        Route::view('/users', 'admin.users.index')->name('users.index');
        Route::get('/users/{user}', function (\App\Models\User $user) {
            return view('admin.users.show', compact('user'));
        })->name('users.show');

        // Licenses
        Route::view('/licenses', 'admin.licenses.index')->name('licenses.index');
        Route::get('/licenses/{license}', function (\App\Models\License $license) {
            return view('admin.licenses.show', compact('license'));
        })->name('licenses.show');

        // Orders
        Route::view('/orders', 'admin.orders.index')->name('orders.index');

        // Transactions + CSV
        Route::get('/transactions', function () {
            return view('admin.transactions.index');
        })->name('transactions.index');
        Route::get('/transactions/export', [\App\Http\Controllers\Admin\TransactionCsvController::class, 'export'])
            ->name('transactions.export');

        // Audit
        Route::view('/audit', 'admin.audit.index')->name('audit.index');

        // Funnel
        Route::view('/funnel', 'admin.funnel.index')->name('funnel.index');

        Route::post('/logout', function () {
            auth()->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/login');
        })->name('logout');
    });