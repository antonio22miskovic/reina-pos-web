<?php

declare(strict_types=1);

use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\OnboardingD0Notification;
use App\Notifications\OnboardingD3Notification;
use App\Notifications\OnboardingD7Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
    config([
        'reina.desktop_download_url' => 'https://downloads.example.com/installer.exe',
        'reina.video_tutorial_url'    => 'https://www.youtube.com/watch?v=test',
        'reina.whatsapp_support'     => 'https://wa.me/584140000000',
        'reina.instructions_url'     => 'https://docs.reina-pos.com/test',
    ]);
});

function makeLifetimeLicense(): array
{
    $user = User::factory()->create();
    $license = License::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'key'     => 'test-key-xyz',
        'status'  => 'lifetime',
        'issued_at' => now(),
        'expires_at' => null,
    ]);
    return [$user, $license];
}

it('D+0 envía notificación al usuario', function () {
    [$user, $license] = makeLifetimeLicense();

    $user->notify(new OnboardingD0Notification($user, $license));

    Notification::assertSentTo($user, OnboardingD0Notification::class);
});

it('D+0 Mailable devuelve MailMessage válido con actionUrl', function () {
    [$user, $license] = makeLifetimeLicense();

    $notification = new OnboardingD0Notification($user, $license);
    $mail = $notification->toMail($user);

    expect($mail)->toBeInstanceOf(MailMessage::class);
    expect($mail->actionUrl)->not->toBeNull();
    // La URL del action contiene /api/download/ y el token generado.
    expect($mail->actionUrl)->toContain('/api/download/');
});

it('D+3 envía notificación al usuario', function () {
    [$user, $license] = makeLifetimeLicense();
    $user->notify(new OnboardingD3Notification($license));
    Notification::assertSentTo($user, OnboardingD3Notification::class);
});

it('D+3 Mailable tiene actionUrl a la guía', function () {
    [$user, $license] = makeLifetimeLicense();
    $mail = (new OnboardingD3Notification($license))->toMail($user);
    expect($mail->actionUrl)->toContain('docs.reina-pos.com');
});

it('D+7 envía notificación al usuario', function () {
    [$user, $license] = makeLifetimeLicense();
    $user->notify(new OnboardingD7Notification($license));
    Notification::assertSentTo($user, OnboardingD7Notification::class);
});

it('D+7 Mailable tiene link al grupo de WhatsApp', function () {
    [$user, $license] = makeLifetimeLicense();
    $mail = (new OnboardingD7Notification($license))->toMail($user);
    expect($mail->actionUrl)->toContain('wa.me/584140000000');
});