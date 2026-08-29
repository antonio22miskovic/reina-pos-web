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
 * Emite la licencia de prueba (30 días por defecto) para un usuario recién registrado.
 *
 * Reglas de negocio:
 *  - Un usuario sólo puede tener una licencia activa a la vez.
 *  - Si ya tiene una licencia `active` o `lifetime` vigente, lanza LicenseException.
 *  - El `key` es un JWT firmado con RS256 usando `GenerateSignedLicenseKey`.
 *  - El JWT incluye `exp` porque el trial expira.
 *  - Toda emisión queda registrada en `audit_logs`.
 */
class IssueTrialLicenseAction
{
    /**
     * @throws LicenseException cuando el usuario ya tiene una licencia activa.
     * @throws RuntimeException  cuando no existe el plan `trial` sembrado
     *                            o cuando falta la clave privada RSA.
     */
    public function execute(User $user): License
    {
        $plan = Plan::where('code', 'trial')->where('active', true)->first();
        if (!$plan) {
            throw new RuntimeException('El plan trial no está configurado. Ejecuta php artisan db:seed.');
        }

        return DB::transaction(function () use ($user, $plan) {
            $hasActive = License::where('user_id', $user->id)
                ->whereIn('status', [License::STATUS_ACTIVE, License::STATUS_LIFETIME])
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->exists();

            if ($hasActive) {
                throw LicenseException::userAlreadyHasActive($user);
            }

            $durationDays = (int) config('reina.license.trial_duration_days', 30);

            /** @var GenerateSignedLicenseKey $keyGen */
            $keyGen = app(GenerateSignedLicenseKey::class);
            $key = $keyGen->execute($user, days: $durationDays);

            $issuedAt = now();
            $expiresAt = $issuedAt->copy()->addDays($durationDays);

            $license = License::create([
                'user_id'    => $user->id,
                'plan_id'    => $plan->id,
                'key'        => $key,
                'status'     => License::STATUS_ACTIVE,
                'issued_at'  => $issuedAt,
                'expires_at' => $expiresAt,
            ]);

            AuditLog::create([
                'actor_id'    => $user->id,
                'action'      => 'license.issued.trial',
                'target_type' => License::class,
                'target_id'   => $license->id,
                'after'       => $license->only(['user_id', 'plan_id', 'status', 'issued_at', 'expires_at']),
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            return $license;
        });
    }
}