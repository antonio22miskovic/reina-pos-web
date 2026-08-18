<?php

namespace App\Actions\Licensing;

use App\Domain\Exceptions\AdminActionException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Revoca una licencia activa (manual desde el panel admin).
 *
 * Reglas:
 *  - `reason` ≥10 caracteres obligatorio para licencias `lifetime`.
 *  - Para `active` (trial) el reason es opcional pero recomendado.
 *  - Marca `status=revoked` + `revoked_at` + `revoked_reason`.
 *  - Genera `audit_logs` con actor + before/after.
 *
 * NO envía email automáticamente (la cancelación de licencia la maneja el
 * componente Livewire si quiere notificar).
 */
class RevokeLicenseAction
{
    public function execute(License $license, User $actor, string $reason): License
    {
        $reason = trim($reason);

        if ($license->status === License::STATUS_REVOKED) {
            throw new RuntimeException('La licencia ya está revocada.');
        }

        if ($license->status === License::STATUS_LIFETIME && strlen($reason) < AdminActionException::REASON_MIN) {
            throw AdminActionException::reasonTooShort(AdminActionException::REASON_MIN);
        }

        return DB::transaction(function () use ($license, $actor, $reason) {
            $before = $license->only(['status', 'revoked_at', 'revoked_reason']);

            $license->update([
                'status'         => License::STATUS_REVOKED,
                'revoked_at'     => now(),
                'revoked_reason' => $reason,
            ]);

            AuditLog::create([
                'actor_id'    => $actor->id,
                'action'      => 'license.revoked.admin',
                'target_type' => License::class,
                'target_id'   => $license->id,
                'before'      => $before,
                'after'       => $license->only(['status', 'revoked_at', 'revoked_reason']),
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            return $license;
        });
    }
}