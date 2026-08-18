<?php

namespace App\Actions\Admin;

use App\Domain\Exceptions\AdminActionException;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reactiva a un usuario previamente suspendido.
 *
 * Limpia `suspended_until` y `suspended_reason`. El usuario puede volver
 * a autenticarse de inmediato.
 */
class UnsuspendUserAction
{
    public function execute(User $target, User $actor): User
    {
        if (!$target->suspended_until || $target->suspended_until->isPast()) {
            throw AdminActionException::notSuspended($target->email);
        }

        return DB::transaction(function () use ($target, $actor) {
            $before = [
                'suspended_until' => $target->suspended_until->toIso8601String(),
                'suspended_reason' => $target->suspended_reason,
            ];

            $target->forceFill([
                'suspended_until' => null,
                'suspended_reason' => null,
            ])->save();

            AuditLog::create([
                'actor_id'    => $actor->id,
                'action'      => 'user.unsuspended',
                'target_type' => User::class,
                'target_id'   => $target->id,
                'before'      => $before,
                'after'       => ['suspended_until' => null, 'suspended_reason' => null],
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            return $target;
        });
    }
}