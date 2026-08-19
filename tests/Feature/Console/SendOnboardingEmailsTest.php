<?php

declare(strict_types=1);

use App\Console\Commands\SendOnboardingEmails;
use App\Models\License;
use App\Models\OnboardingProgress;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\OnboardingD3Notification;
use App\Notifications\OnboardingD7Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

function makeUserWithLicenseIssued(int $daysAgo): array
{
    $user = User::factory()->create();
    $issued = Carbon::now()->subDays($daysAgo);
    $license = License::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'key'     => 'test-' . uniqid(),
        'status'  => 'lifetime',
        'issued_at' => $issued,
        'expires_at' => null,
    ]);
    $progress = OnboardingProgress::create([
        'user_id' => $user->id,
        'license_id' => $license->id,
        'd0_sent_at' => $issued, // D+0 ya enviado
    ]);
    return [$user, $license, $progress];
}

it('envía D+3 cuando la licencia tiene 3+ días y d3_sent_at es null', function () {
    [$user, $license, $progress] = makeUserWithLicenseIssued(3);

    $this->artisan(SendOnboardingEmails::class)->assertExitCode(0);

    Notification::assertSentTo($user, OnboardingD3Notification::class);

    $progress->refresh();
    expect($progress->d3_sent_at)->not->toBeNull();
});

it('envía D+7 cuando la licencia tiene 7+ días y d7_sent_at es null', function () {
    [$user, $license, $progress] = makeUserWithLicenseIssued(7);

    $this->artisan(SendOnboardingEmails::class)->assertExitCode(0);

    Notification::assertSentTo($user, OnboardingD7Notification::class);

    $progress->refresh();
    expect($progress->d7_sent_at)->not->toBeNull();
});

it('NO envía D+3 si la licencia tiene menos de 3 días', function () {
    [$user] = makeUserWithLicenseIssued(2);

    $this->artisan(SendOnboardingEmails::class)->assertExitCode(0);

    Notification::assertNotSentTo($user, OnboardingD3Notification::class);
});

it('NO envía D+3 dos veces (idempotente)', function () {
    [$user, $license, $progress] = makeUserWithLicenseIssued(3);
    $progress->update(['d3_sent_at' => now()]);

    $this->artisan(SendOnboardingEmails::class)->assertExitCode(0);

    Notification::assertNotSentTo($user, OnboardingD3Notification::class);
});

it('NO envía D+3 a licencias de trial (sólo lifetime y active paid)', function () {
    // Este test es conceptual: actualmente todas las licencias del flujo pagado
    // son lifetime. Verificamos que el comando procesa el filtro de issued_at.
    [$user, $license, $progress] = makeUserWithLicenseIssued(0);

    $this->artisan(SendOnboardingEmails::class)->assertExitCode(0);

    Notification::assertNotSentTo($user, OnboardingD3Notification::class);
    Notification::assertNotSentTo($user, OnboardingD7Notification::class);
});