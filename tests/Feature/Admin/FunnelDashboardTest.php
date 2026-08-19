<?php

declare(strict_types=1);

use App\Livewire\Admin\Funnel\Index;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\TrackingEvent;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

it('renderiza el dashboard con embudo en vivo', function () {
    $user = User::factory()->create();
    $planId = Plan::where('code', 'lifetime')->value('id');
    // visitor
    TrackingEvent::create(['anonymous_id' => 'a1', 'event_name' => 'page_view', 'properties' => [], 'created_at' => now()]);
    TrackingEvent::create(['anonymous_id' => 'a2', 'event_name' => 'page_view', 'properties' => [], 'created_at' => now()]);
    // registered
    TrackingEvent::create(['user_id' => $user->id, 'event_name' => 'register_completed', 'properties' => [], 'created_at' => now()]);
    // trialed
    $order = Order::create(['user_id' => $user->id, 'plan_id' => $planId, 'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending']);
    License::create(['user_id' => $user->id, 'plan_id' => $planId, 'key' => 'k1', 'status' => 'lifetime', 'issued_at' => now(), 'expires_at' => null]);
    // paid
    Payment::create(['order_id' => $order->id, 'gateway' => 'stripe', 'status' => 'paid', 'amount_cents' => 14900, 'currency' => 'USD', 'updated_at' => now(), 'gateway_payload' => ['session_id' => 'cs_x']]);

    Livewire::test(Index::class)
        ->assertSee('Embudo en vivo')
        ->assertSee('Visitantes')
        ->assertSee('Registros')
        ->assertSee('Trials emitidos')
        ->assertSee('Pagos completados');
});

it('muestra el chart SVG de pagos por gateway cuando hay datos', function () {
    $user = User::factory()->create();
    $order = Order::create(['user_id' => $user->id, 'plan_id' => Plan::where('code', 'lifetime')->value('id'), 'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'paid', 'paid_at' => now()]);
    Payment::create(['order_id' => $order->id, 'gateway' => 'stripe', 'status' => 'paid', 'amount_cents' => 14900, 'currency' => 'USD', 'updated_at' => now(), 'gateway_payload' => ['session_id' => 'cs_x']]);

    Livewire::test(Index::class)
        ->assertSee('Pagos por gateway')
        ->assertSee('stripe');
});

it('muestra mensaje "sin cohortes" cuando la tabla está vacía', function () {
    Livewire::test(Index::class)
        ->assertSee('Sin cohortes materializadas')
        ->assertSee('materialize-funnel-cohorts');
});