<?php

declare(strict_types=1);

use App\Actions\Tracking\RecordFunnelEventAction;
use App\Models\TrackingEvent;

beforeEach(function () {
    config(['reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx']);
});

it('persiste un evento válido del funnel', function () {
    $event = app(RecordFunnelEventAction::class)->execute([
        'event_name'   => 'cta_click',
        'anonymous_id' => 'anon-123',
        'url'          => 'https://reina-pos.com/',
        'referrer'     => 'https://google.com',
        'properties'   => ['cta_id' => 'hero_primary'],
    ]);

    expect($event)->toBeInstanceOf(TrackingEvent::class);
    expect($event->event_name)->toBe('cta_click');
    expect($event->properties)->toMatchArray(['cta_id' => 'hero_primary']);
});

it('es idempotente por event_id cuando el cliente lo envía', function () {
    $action = app(RecordFunnelEventAction::class);

    $first = $action->execute([
        'event_name' => 'page_view',
        'event_id'   => 'evt-uuid-001',
        'url'        => '/',
    ]);
    $second = $action->execute([
        'event_name' => 'page_view',
        'event_id'   => 'evt-uuid-001',
        'url'        => '/',
    ]);

    expect($second->id)->toBe($first->id);
    expect(TrackingEvent::count())->toBe(1);
});

it('es idempotente por minuto cuando no hay event_id', function () {
    $action = app(RecordFunnelEventAction::class);

    $first = $action->execute([
        'event_name'   => 'page_view',
        'anonymous_id' => 'anon-123',
        'url'          => '/',
    ]);
    $second = $action->execute([
        'event_name'   => 'page_view',
        'anonymous_id' => 'anon-123',
        'url'          => '/',
    ]);

    expect($second->id)->toBe($first->id);
    expect(TrackingEvent::count())->toBe(1);
});

it('rechaza event_name vacío', function () {
    expect(fn () => app(RecordFunnelEventAction::class)->execute([
        'event_name' => '',
    ]))->toThrow(InvalidArgumentException::class);
});

it('rechaza event_name de más de 64 caracteres', function () {
    expect(fn () => app(RecordFunnelEventAction::class)->execute([
        'event_name' => str_repeat('a', 65),
    ]))->toThrow(InvalidArgumentException::class);
});