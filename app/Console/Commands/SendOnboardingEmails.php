<?php

namespace App\Console\Commands;

use App\Models\License;
use App\Models\OnboardingProgress;
use App\Notifications\OnboardingD3Notification;
use App\Notifications\OnboardingD7Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Envía emails D+3 y D+7 a usuarios cuya licencia se emitió hace suficiente
 * tiempo y todavía no recibieron el email correspondiente.
 *
 * Corre diariamente a medianoche (definido en Kernel::schedule).
 * D+0 NO se envía aquí — se dispara inmediatamente en ApprovePaymentAction.
 */
class SendOnboardingEmails extends Command
{
    protected $signature = 'reina:send-onboarding-emails';
    protected $description = 'Envía emails D+3 y D+7 a usuarios en onboarding.';

    public function handle(): int
    {
        $now = Carbon::now();

        $d3Count = 0;
        $d7Count = 0;

        OnboardingProgress::with('license', 'user')
            ->whereNull('d3_sent_at')
            ->whereHas('license', fn ($q) => $q->where('issued_at', '<=', $now->copy()->subDays(3)))
            ->chunk(200, function ($rows) use (&$d3Count) {
                foreach ($rows as $row) {
                    $row->user->notify(new OnboardingD3Notification($row->license));
                    $row->markD3Sent();
                    $d3Count++;
                }
            });

        OnboardingProgress::with('license', 'user')
            ->whereNull('d7_sent_at')
            ->whereHas('license', fn ($q) => $q->where('issued_at', '<=', $now->copy()->subDays(7)))
            ->chunk(200, function ($rows) use (&$d7Count) {
                foreach ($rows as $row) {
                    $row->user->notify(new OnboardingD7Notification($row->license));
                    $row->markD7Sent();
                    $d7Count++;
                }
            });

        $this->info("Onboarding: D+3 enviados={$d3Count}, D+7 enviados={$d7Count}.");
        return self::SUCCESS;
    }
}