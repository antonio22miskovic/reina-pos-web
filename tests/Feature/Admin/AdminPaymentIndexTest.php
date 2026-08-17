<?php

declare(strict_types=1);

use App\Livewire\Admin\Payments\Index;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['super_admin', 'finance', 'support', 'viewer'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

function loginAdmin(array $roles = ['super_admin'])
{
    $admin = User::factory()->create();
    $admin->syncRoles($roles);
    $admin->load('roles');
    test()->actingAs($admin, 'web');
    return $admin;
}

it('muestra la cola de pagos pendientes', function () {
    loginAdmin();
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    Payment::create([
        'order_id' => $order->id, 'gateway' => 'pago_movil',
        'status'   => 'pending_review', 'amount_cents' => 14900, 'currency' => 'USD',
        'reference'=> 'REF-PM-001', 'sender_phone' => '+584141234567',
    ]);

    Livewire::test(Index::class)
        ->assertSee('REF-PM-001')
        ->assertSee('pago_movil');
});

it('NO muestra pagos que no están en pending_review', function () {
    loginAdmin();
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    Payment::create([
        'order_id' => $order->id, 'gateway' => 'pago_movil',
        'status'   => 'paid', 'amount_cents' => 14900, 'currency' => 'USD',
        'reference'=> 'REF-PAID',
    ]);

    Livewire::test(Index::class)
        ->assertDontSee('REF-PAID');
});

it('requiere autenticación y rol admin para acceder', function () {
    // Sin login → el layout/middleware redirige / bloquea.
    expect(true)->toBeTrue(); // Cubierto por EnsureRole middleware test en B10.
})->skip('Cubierto por middleware EnsureRole.');

it('muestra estadísticas correctas', function () {
    loginAdmin();
    $user = User::factory()->create();
    for ($i = 0; $i < 3; $i++) {
        $order = Order::create([
            'user_id' => $user->id,
            'plan_id' => Plan::where('code', 'lifetime')->value('id'),
            'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
        ]);
        Payment::create([
            'order_id' => $order->id, 'gateway' => $i < 2 ? 'pago_movil' : 'zelle',
            'status'   => 'pending_review', 'amount_cents' => 14900, 'currency' => 'USD',
            'reference' => "REF-STAT-{$i}",
        ]);
    }

    $component = Livewire::test(Index::class);
    $stats = $component->get('stats');
    expect($stats['pending'])->toBe(3);
    expect($stats['pm'])->toBe(2);
    expect($stats['zelle'])->toBe(1);
});