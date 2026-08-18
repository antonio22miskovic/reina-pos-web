<?php

namespace App\Actions\Licensing;

use App\Domain\Exceptions\AdminActionException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Extiende la duración de una licencia trial (status=active con expires_at futuro).
 *
 * Reglas:
 *  - Solo aplica a licencias `active` (no `lifetime`).
 *  - `days` ≥ 1, ≤ 365.
 *  - Si actor NO es super_admin y los días totales (lo que ya tenía + extensión) > 60:
 *   → error. Sólo super_admin puede extender más allá de 60 días.
 *  - Audita antes/después.
 */
class ExtendTrialAction
{
    public const MAX_NON_SUPER_DAYS = 60;
    public const MAX_DAYS = 365;

    public function execute(License $license, User $actor, int $days): License
    {
        if ($license->status !== License::STATUS_ACTIVE) {
            throw new RuntimeException('Sólo se pueden extender licencias activas (trial).');
        }

        if ($license->plan->code !== Plan::TRIAL_KEY) {
            throw new RuntimeException('Sólo las licencias trial se pueden extender.');
        }

        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new \InvalidArgumentException(sprintf('Los días deben estar entre 1 y %d.', self::MAX_DAYS));
        }

        $currentExpiry = $license->expires_at ?? now();
        $totalDaysRemaining = max(0, (int) now()->diffInDays($currentExpiry, false));
        $newTotalRemaining = $totalDaysRemaining + $days;

        if (!$actor->hasRole('super_admin') && $newTotalRemaining > self::MAX_NON_SUPER_DAYS) {
            throw AdminActionException::durationTooLong(self::MAX_NON_SUPER_DAYS);
        }

        return DB::transaction(function () use ($license, $actor, $days, $currentExpiry) {
            $beforeExpiry = $license->expires_at?->toIso8601String();
            $newExpiry = $currentExpiry->copy()->addDays($days);

            $license->update(['expires_at' => $newExpiry]);

            AuditLog::create([
                'actor_id'    => $actor->id,
                'action'      => 'license.extended.admin',
                'target_type' => License::class,
                'target_id'   => $license->id,
                'before'      => ['expires_at' => $beforeExpiry, 'added_days' => 0],
                'after'       => ['expires_at' => $newExpiry->toIso8601String(), 'added_days' => $days],
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            return $license;
        });
    }
}