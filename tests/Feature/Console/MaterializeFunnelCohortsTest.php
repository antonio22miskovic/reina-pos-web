<?php

declare(strict_types=1);

use App\Console\Commands\MaterializeFunnelCohorts;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;

it('materializa cohortes con contadores correctos', function () {
    // Cohorte de hace 2 semanas.
    $cohortWeek = Carbon::now()->subWeeks(2)->startOfWeek()->toDateString();
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $userC = User::factory()->create();

    // register_completed para 3 usuarios.
    foreach ([$userA, $userB, $userC] as $u) {
        TrackingEvent::create([
            'user_id'    => $u->id,
            'event_name' => 'register_completed',
            'properties' => ['cohort_week' => $cohortWeek],
            'created_at' => Carbon::parse($cohortWeek),
        ]);
    }
    // trial_issued para A y B (no C).
    TrackingEvent::create(['user_id' => $userA->id, 'event_name' => 'trial_issued', 'properties' => [], 'created_at' => Carbon::now()]);
    TrackingEvent::create(['user_id' => $userB->id, 'event_name' => 'trial_issued', 'properties' => [], 'created_at' => Carbon::now()]);
    // payment_succeeded sólo para A.
    TrackingEvent::create(['user_id' => $userA->id, 'event_name' => 'payment_succeeded', 'properties' => [], 'created_at' => Carbon::now()]);

    $this->artisan(MaterializeFunnelCohorts::class)->assertExitCode(0);

    $row = \DB::table('funnel_cohorts')->where('cohort_week', $cohortWeek)->first();
    expect($row)->not->toBeNull();
    expect($row->registered_count)->toBe(3);
    expect($row->trialed_count)->toBe(2);
    expect($row->paid_count)->toBe(1);
});

it('re-ejecutar actualiza los contadores (idempotente)', function () {
    $cohortWeek = Carbon::now()->subWeek()->startOfWeek()->toDateString();
    $user = User::factory()->create();
    TrackingEvent::create(['user_id' => $user->id, 'event_name' => 'register_completed', 'properties' => ['cohort_week' => $cohortWeek], 'created_at' => Carbon::now()]);

    $this->artisan(MaterializeFunnelCohorts::class)->assertExitCode(0);
    $first = \DB::table('funnel_cohorts')->where('cohort_week', $cohortWeek)->value('registered_count');
    expect($first)->toBe(1);

    $this->artisan(MaterializeFunnelCohorts::class)->assertExitCode(0);
    $second = \DB::table('funnel_cohorts')->where('cohort_week', $cohortWeek)->value('registered_count');
    expect($second)->toBe(1);
});

it('ignora eventos fuera de la ventana (--weeks=N)', function () {
    // Cohorte de hace 12 semanas: fuera de la ventana default de 8.
    $cohortWeek = Carbon::now()->subWeeks(12)->startOfWeek()->toDateString();
    $user = User::factory()->create();
    TrackingEvent::create(['user_id' => $user->id, 'event_name' => 'register_completed', 'properties' => ['cohort_week' => $cohortWeek], 'created_at' => Carbon::now()]);

    $this->artisan(MaterializeFunnelCohorts::class)->assertExitCode(0);

    expect(\DB::table('funnel_cohorts')->where('cohort_week', $cohortWeek)->exists())->toBeFalse();
});

it('soporta --weeks para ampliar la ventana', function () {
    $cohortWeek = Carbon::now()->subWeeks(12)->startOfWeek()->toDateString();
    $user = User::factory()->create();
    TrackingEvent::create(['user_id' => $user->id, 'event_name' => 'register_completed', 'properties' => ['cohort_week' => $cohortWeek], 'created_at' => Carbon::now()]);

    $this->artisan(MaterializeFunnelCohorts::class, ['--weeks' => 20])->assertExitCode(0);

    expect(\DB::table('funnel_cohorts')->where('cohort_week', $cohortWeek)->exists())->toBeTrue();
});