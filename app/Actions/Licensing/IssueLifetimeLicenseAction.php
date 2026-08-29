<?php

namespace App\Actions\Licensing;

use App\Domain\Exceptions\LicenseException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Emite una licencia LIFETIME (vitalicia, sin expiración) para un usuario que pagó.
 *
 * Reglas:
 *  - Requiere el plan `lifetime` sembrado y activo.
 *  - Si el usuario ya tiene una licencia `lifetime` vigente → lanza LicenseException.
 *  - Si tiene licencias `active` (trial) o anteriores → las revoca con motivo `upgraded_to_lifetime`.
 *  - El `key` es un JWT RS256 firmado con `GenerateSignedLicenseKey` SIN campo `exp` (vitalicia).
 *  - Audita antes/después.
 */
class IssueLifetimeLicenseAction
{
    /**
     * @throws LicenseException cuando el usuario ya tiene una licencia lifetime.
     * @throws RuntimeException  cuando no existe el plan `lifetime` sembrado
     *                            o cuando falta la clave privada RSA.
     */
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

            /** @var GenerateSignedLicenseKey $keyGen */
            $keyGen = app(GenerateSignedLicenseKey::class);
            $key = $keyGen->execute($user, days: null); // null = vitalicia, omite `exp`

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
}