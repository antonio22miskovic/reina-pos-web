<?php

namespace App\Actions\Licensing;

use App\Domain\Exceptions\LicenseException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Emite una licencia LIFETIME para un usuario que ya pagó.
 *
 * Reglas:
 *  - Requiere el `Plan` con code `lifetime` sembrado y activo.
 *  - Si el usuario ya tiene una licencia `lifetime` vigente → lanza LicenseException.
 *  - Si tiene licencias `active` (trial) o anteriores → las revoca con motivo `upgraded_to_lifetime`.
 *  - El `key` es un UUID firmado HS256 con `config('reina.license.secret')`.
 *  - `expires_at = null` (no expira).
 *  - Toda emisión queda registrada en `audit_logs`.
 */
class IssueLifetimeLicenseAction
{
    public function execute(User $user): License
    {
        $plan = Plan::where('code', 'lifetime')->where('active', true)->first();
        if (!$plan) {
            throw new RuntimeException('El plan lifetime no está configurado. Ejecuta php artisan db:seed.');
        }

        $existingLifetime = License::where('user_id', $user->id)
            ->where('status', License::STATUS_LIFETIME)
            ->first();
        if ($existingLifetime) {
            throw LicenseException::userAlreadyHasActive($user);
        }

        return DB::transaction(function () use ($user, $plan) {
            $previousActive = License::where('user_id', $user->id)
                ->where('status', License::STATUS_ACTIVE)
                ->get();

            $key = $this->generateSignedKey($user);

            $now = now();

            foreach ($previousActive as $prev) {
                $prev->update([
                    'status'         => License::STATUS_REVOKED,
                    'revoked_at'     => $now,
                    'revoked_reason' => 'upgraded_to_lifetime',
                ]);
                AuditLog::create([
                    'actor_id'    => $user->id,
                    'action'      => 'license.revoked.upgraded_to_lifetime',
                    'target_type' => License::class,
                    'target_id'   => $prev->id,
                    'before'      => $prev->only(['status', 'expires_at']),
                    'after'       => ['status' => License::STATUS_REVOKED, 'revoked_reason' => 'upgraded_to_lifetime'],
                    'ip'          => request()?->ip(),
                    'created_at'  => $now,
                ]);
            }

            $license = License::create([
                'user_id'    => $user->id,
                'plan_id'    => $plan->id,
                'key'        => $key,
                'status'     => License::STATUS_LIFETIME,
                'issued_at'  => $now,
                'expires_at' => null,
            ]);

            AuditLog::create([
                'actor_id'    => $user->id,
                'action'      => 'license.issued.lifetime',
                'target_type' => License::class,
                'target_id'   => $license->id,
                'after'       => $license->only(['user_id', 'plan_id', 'status', 'issued_at']),
                'ip'          => request()?->ip(),
                'created_at'  => $now,
            ]);

            return $license;
        });
    }

    /**
     * Genera un UUID firmado con HMAC-SHA256. El secreto debe estar definido en .env.
     */
    private function generateSignedKey(User $user): string
    {
        $secret = config('reina.license.secret');
        if (!$secret) {
            throw new RuntimeException('REINA_LICENSE_SECRET no está definido en .env.');
        }
        $payload = sprintf('%s|%s|%s', $user->id, $user->email, now()->timestamp);
        $signature = hash_hmac('sha256', $payload, $secret);
        return Str::uuid()->toString() . '.' . substr($signature, 0, 32);
    }
}