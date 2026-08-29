<?php

namespace App\Actions\Licensing;

use App\Models\User;
use Firebase\JWT\JWT;
use RuntimeException;

/**
 * Genera una licencia JWT firmada con RS256.
 *
 * Payload (alineado con `nexa-admin-tool`):
 *  - iss     : "reina-pos-licensing"
 *  - iat     : unix timestamp de emisión
 *  - businessId : RIF del usuario (o su id como fallback) — string en MAYÚSCULAS, sin guiones
 *  - hwId    : vacío al emitir (el desktop se autollenará al instalar)
 *  - exp     : unix timestamp de expiración (omitido en licencias vitalicias)
 *
 * La firma usa la `private_key_pem` configurada en `config('reina.license.private_key_pem')`.
 * El desktop verifica con la `public_key_pem` correspondiente.
 */
class GenerateSignedLicenseKey
{
    /**
     * Genera un JWT firmado.
     *
     * @param  string|null $businessId  RIF o identificador del negocio (default: email del usuario en mayúsculas).
     * @param  string|null $hwId        ID de hardware (default: vacío; el desktop se autollenará).
     * @param  int|null     $days        Días hasta expiración (null = vitalicia, omite `exp`).
     */
    public function execute(User $user, ?string $businessId = null, ?string $hwId = null, ?int $days = 30): string
    {
        $privateKey = config('reina.license.private_key_pem');
        if (!$privateKey) {
            throw new RuntimeException(
                'REINA_LICENSE_PRIVATE_KEY no está definida. ' .
                'En producción: variable de entorno. En local: storage/private.key. ' .
                'Ejecutá ./bin/setup-keys.sh para diagnosticar.'
            );
        }

        $now = time();
        $payload = [
            'iss'        => (string) config('reina.license.issuer', 'reina-pos-licensing'),
            'iat'        => $now,
            'businessId' => strtoupper(str_replace('-', '', $businessId ?? $user->email)),
            'hwId'       => (string) ($hwId ?? ''),
        ];

        if ($days !== null && $days > 0) {
            $payload['exp'] = $now + ($days * 86400);
        }

        return JWT::encode(
            $payload,
            $privateKey,
            (string) config('reina.license.algorithm', 'RS256'),
            'reina-pos', // kid — firebase/php-jwt v7 lo requiere en header para lookup del keyset
        );
    }
}