<?php

declare(strict_types=1);

use App\Actions\Tracking\ServerSideTracker;
use App\Models\TrackingEvent;
use App\Models\User;

it('registra un evento con user_id', function () {
    $user = User::factory()->create();
    $event = app(ServerSideTracker::class)->track(
        eventName: 'register_completed',
        properties: ['plan_code' => 'lifetime'],
        userId: $user->id,
    );

    expect($event)->toBeInstanceOf(TrackingEvent::class);
    expect($event->event_name)->toBe('register_completed');
    expect($event->user_id)->toBe($user->id);
    expect($event->properties)->toMatchArray(['plan_code' => 'lifetime']);
});

it('registra un evento anónimo con anonymous_id', function () {
    $event = app(ServerSideTracker::class)->track(
        eventName: 'pricing_viewed',
        properties: ['from_page' => '/'],
        anonymousId: 'anon-abc-123',
    );

    expect($event->user_id)->toBeNull();
    expect($event->anonymous_id)->toBe('anon-abc-123');
    expect($event->event_name)->toBe('pricing_viewed');
});

it('cohortWeek devuelve el lunes de la semana actual', function () {
    $cohort = ServerSideTracker::cohortWeek();
    // Verifica formato Y-m-d.
    expect($cohort)->toMatch('/^\d{4}-\d{2}-\d{2}$/');
    // El lunes de esta semana.
    $monday = now()->startOfWeek()->toDateString();
    expect($cohort)->toBe($monday);
});

it('persiste properties como jsonb', function () {
    $user = User::factory()->create();
    $event = app(ServerSideTracker::class)->track(
        eventName: 'payment_succeeded',
        properties: ['gateway' => 'stripe', 'amount_cents' => 14900, 'plan_code' => 'lifetime'],
        userId: $user->id,
    );

    $event->refresh();
    expect($event->properties['gateway'])->toBe('stripe');
    expect($event->properties['amount_cents'])->toBe(14900);
});