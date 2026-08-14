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
 * Emite la licencia de prueba (30 días por defecto) para un usuario recién registrado.
 *
 * Reglas de negocio:
 *  - Un usuario sólo puede tener una licencia activa a la vez.
 *  - Si ya tiene una licencia `active` o `lifetime` vigente, lanza LicenseException.
 *  - El `key` es un UUID firmado con HMAC-SHA256 usando `config('reina.license.secret')`.
 *  - Toda emisión queda registrada en `audit_logs`.
 */
class IssueTrialLicenseAction
{
    /**
     * @throws LicenseException cuando el usuario ya tiene una licencia activa.
     * @throws RuntimeException  cuando no existe el plan `trial` sembrado.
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

            $key = $this->generateSignedKey($user);

            $durationDays = (int) config('reina.license.trial_duration_days', 30);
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