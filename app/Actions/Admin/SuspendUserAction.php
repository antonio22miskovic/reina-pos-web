<?php

namespace App\Actions\Admin;

use App\Domain\Exceptions\AdminActionException;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\UserSuspendedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Suspende a un usuario por N días con una razón obligatoria.
 *
 * Reglas:
 *  - `reason` ≥10 caracteres.
 *  - Duración máxima 30 días por defecto (configurable). Más requiere super_admin
 *    (chequeado en el caller / Livewire).
 *  - Genera audit_log con actor + before/after.
 *  - Envía email al usuario notificando la suspensión.
 */
class SuspendUserAction
{
    public const MIN_REASON_LENGTH = 10;

    public function execute(User $target, User $actor, int $days, string $reason): User
    {
        $reason = trim($reason);
        if (strlen($reason) < self::MIN_REASON_LENGTH) {
            throw AdminActionException::reasonTooShort(self::MIN_REASON_LENGTH);
        }

        $maxDays = (int) config('reina.admin.max_suspend_days', 30);
        if ($days > $maxDays && !$actor->hasRole('super_admin')) {
            throw AdminActionException::durationTooLong($maxDays);
        }

        return DB::transaction(function () use ($target, $actor, $days, $reason) {
            $before = [
                'suspended_until' => $target->suspended_until?->toIso8601String(),
                'suspended_reason' => $target->suspended_reason,
            ];

            $target->forceFill([
                'suspended_until' => Carbon::now()->addDays($days),
                'suspended_reason' => $reason,
            ])->save();

            AuditLog::create([
                'actor_id'    => $actor->id,
                'action'      => 'user.suspended',
                'target_type' => User::class,
                'target_id'   => $target->id,
                'before'      => $before,
                'after'       => [
                    'suspended_until' => $target->suspended_until->toIso8601String(),
                    'reason' => $reason,
                    'days'   => $days,
                ],
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            // Invalida tokens (Sanctum) para que no pueda seguir logueado.
            $target->tokens()->delete();

            // Notifica al usuario.
            $target->notify(new UserSuspendedNotification($days, $reason));

            return $target;
        });
    }
}