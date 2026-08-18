<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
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

/**
 * Crea un admin con 2FA ya configurado y confirmado para evitar la redirección
 * del middleware EnsureTwoFactorConfirmed.
 */
function createAdmin(): User
{
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $admin->forceFill([
        'two_factor_secret'        => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ])->save();
    return $admin;
}

it('admin puede descargar CSV de transactions', function () {
    $user = User::factory()->create(['email' => 'cliente@example.com']);
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'paid',
    ]);
    $payment = \App\Models\Payment::create([
        'order_id' => $order->id, 'gateway' => 'stripe', 'status' => 'paid',
        'amount_cents' => 14900, 'currency' => 'USD',
        'gateway_payload' => ['session_id' => 'cs_x'],
    ]);
    Transaction::create([
        'payment_id' => $payment->id,
        'user_id'    => $user->id,
        'type'       => 'charge',
        'amount_cents' => 14900,
        'currency'   => 'USD',
        'gateway'    => 'stripe',
        'gateway_tx_id' => 'pi_test_001',
    ]);

    $admin = createAdmin();

    $response = $this->actingAs($admin, 'web')
        ->withSession(['2fa_confirmed_at' => time()])
        ->get(route('admin.transactions.export'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = $response->streamedContent();
    $lines = array_filter(explode("\n", $content));
    $firstDataLine = collect($lines)->skip(1)->first();

    expect($firstDataLine)->toContain('cliente@example.com');
    expect($firstDataLine)->toContain('stripe');
    expect($firstDataLine)->toContain('149.00');
});

it('CSV export filtra por gateway', function () {
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id, 'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'paid',
    ]);
    $stripePayment = \App\Models\Payment::create([
        'order_id' => $order->id, 'gateway' => 'stripe', 'status' => 'paid',
        'amount_cents' => 14900, 'currency' => 'USD', 'gateway_payload' => ['session_id' => 'cs_a'],
    ]);
    $binancePayment = \App\Models\Payment::create([
        'order_id' => $order->id, 'gateway' => 'binance', 'status' => 'paid',
        'amount_cents' => 14900, 'currency' => 'USD', 'gateway_payload' => ['prepay_id' => 'binance_a'],
    ]);
    Transaction::create(['payment_id' => $stripePayment->id, 'user_id' => $user->id, 'type' => 'charge', 'amount_cents' => 14900, 'currency' => 'USD', 'gateway' => 'stripe']);
    Transaction::create(['payment_id' => $binancePayment->id, 'user_id' => $user->id, 'type' => 'charge', 'amount_cents' => 14900, 'currency' => 'USD', 'gateway' => 'binance']);

    $admin = createAdmin();

    $content = $this->actingAs($admin, 'web')
        ->withSession(['2fa_confirmed_at' => time()])
        ->get(route('admin.transactions.export', ['gateway' => 'stripe']))
        ->streamedContent();

    $lines = array_filter(explode("\n", $content));
    $dataLines = collect($lines)->skip(1);

    expect($dataLines->filter(fn ($l) => str_contains($l, 'stripe'))->count())->toBe(1);
    expect($dataLines->filter(fn ($l) => str_contains($l, 'binance'))->count())->toBe(0);
});

it('CSV export devuelve 403 si el usuario no es admin', function () {
    $user = User::factory()->create(); // sin rol
    $this->actingAs($user, 'web')
        ->get(route('admin.transactions.export'))
        ->assertStatus(403);
});