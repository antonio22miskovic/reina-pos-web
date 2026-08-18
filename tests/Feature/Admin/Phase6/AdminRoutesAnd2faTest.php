<?php

declare(strict_types=1);

use App\Livewire\Admin\Dashboard;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['super_admin', 'finance', 'support', 'viewer'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
});

function actAsSuperAdmin(): User
{
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $admin->forceFill([
        'two_factor_secret'        => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ])->save();
    return $admin;
}

it('admin con 2FA confirmado accede al dashboard', function () {
    $admin = actAsSuperAdmin();

    $this->actingAs($admin, 'web')
        ->withSession(['2fa_confirmed_at' => time()])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard');
});

it('admin SIN 2FA confirmado es redirigido a /admin/2fa/confirm', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $admin->forceFill([
        'two_factor_secret'        => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(), // 2FA configurado...
    ])->save();
    // ...pero sin session('2fa_confirmed_at') en esta sesión.

    $response = $this->actingAs($admin, 'web')
        ->get(route('admin.dashboard'));

    $response->assertRedirect(route('admin.two-factor.confirm'));
});

it('admin SIN 2FA configurado es redirigido a /admin/2fa/enable', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    // Sin two_factor_secret → hasTwoFactorEnabled() = false.
    // Pero requiresTwoFactor() = true → redirect a /admin/2fa/enable.

    $response = $this->actingAs($admin, 'web')
        ->get(route('admin.dashboard'));

    $response->assertRedirect(route('admin.two-factor.enable'));
});

it('usuario sin rol admin es rechazado con 403', function () {
    $user = User::factory()->create(); // sin roles

    $this->actingAs($user, 'web')
        ->withSession(['2fa_confirmed_at' => time()])
        ->get(route('admin.dashboard'))
        ->assertStatus(403);
});

it('admin NO autenticado es redirigido al login', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(); // a /login por el guest middleware
});

it('dashboard renderiza widgets con datos reales', function () {
    $admin = actAsSuperAdmin();
    test()->actingAs($admin, 'web');

    Livewire::test(Dashboard::class)
        ->assertSee('Dashboard');
});