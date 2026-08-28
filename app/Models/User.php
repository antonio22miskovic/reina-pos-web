<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Usuario del sistema. Puede ser cliente final (licencia) o miembro del equipo admin (roles).
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'last_login_at',
        'suspended_until',
        'suspended_reason',
        'force_password_change',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'last_login_at' => 'datetime',
        'suspended_until' => 'datetime',
        'force_password_change' => 'boolean',
        'password' => 'hashed',
    ];

    /**
     * Licencias emitidas a este usuario.
     */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /**
     * Licencia activa actual (la más reciente no revocada/expirada).
     */
    public function activeLicense()
    {
        return $this->hasOne(License::class)->whereIn('status', ['active', 'lifetime'])->latestOfMany('issued_at');
    }

    /**
     * ¿El usuario está actualmente suspendido?
     */
    public function isSuspended(): bool
    {
        return $this->suspended_until && $this->suspended_until->isFuture();
    }

    /**
     * ¿Tiene 2FA confirmado?
     */
    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && !empty($this->two_factor_confirmed_at);
    }

    /**
     * Indica si el usuario requiere 2FA obligatorio (super_admin o finance).
     */
    public function requiresTwoFactor(): bool
    {
        return $this->hasAnyRole(['super_admin', 'finance']);
    }

    /**
     * Verifica un código de 2FA contra su secret.
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (empty($this->two_factor_secret)) return false;
        try {
            $google2fa = app(\Pragmarx\Google2FA\Google2FA::class);
            return $google2fa->verifyKey(decrypt($this->two_factor_secret), $code);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Verifica un recovery code contra los hashes almacenados y lo marca como usado.
     *
     * Storage: `{"hashes": ["$2y$...", ...]}` — un solo uso, hasheado con bcrypt.
     * Migración transparente: si detecta formato viejo (`{"code1": true, ...}`)
     * lo regenera en el siguiente login transparente.
     *
     * @return bool true si el código era válido y aún no fue usado.
     */
    public function verifyRecoveryCode(string $code): bool
    {
        $code = strtolower(trim($code));
        if ($code === '') return false;

        $stored = $this->decryptRecoveryCodes();

        // Migración transparente: si quedó formato viejo (key=>true en plano), regenerar.
        if ($this->isLegacyRecoveryFormat($stored)) {
            $this->generateRecoveryCodes();
            return false; // el código plaintext viejo ya no es válido; pedir regenerar.
        }

        $hashes = $stored['hashes'] ?? [];
        foreach ($hashes as $i => $hash) {
            if (\Illuminate\Support\Facades\Hash::check($code, $hash)) {
                unset($hashes[$i]);
                $stored['hashes'] = array_values($hashes);
                $this->two_factor_recovery_codes = encrypt(json_encode($stored));
                $this->save();
                return true;
            }
        }
        return false;
    }

    /**
     * Devuelve siempre `[]` por seguridad (no exponer hashes de la BD).
     *
     * @deprecated usar `decryptRecoveryCodes()` internamente.
     */
    public function recoveryCodes(): array
    {
        return [];
    }

    /**
     * Genera y guarda un set nuevo de recovery codes hasheados (bcrypt).
     *
     * @return array<int, string> Los 8 códigos en texto plano (mostrar UNA sola vez al admin).
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plainCodes = [];
        $hashes = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtolower(bin2hex(random_bytes(5))); // 10 chars hex = 40 bits entropía
            $plainCodes[] = $code;
            $hashes[] = \Illuminate\Support\Facades\Hash::make($code);
        }
        $this->two_factor_recovery_codes = encrypt(json_encode(['hashes' => $hashes]));
        $this->save();

        return $plainCodes;
    }

    /**
     * Lee y deserializa los recovery codes del campo encriptado.
     */
    protected function decryptRecoveryCodes(): array
    {
        if (empty($this->two_factor_recovery_codes)) return [];
        try {
            $raw = decrypt($this->two_factor_recovery_codes);
            return json_decode($raw, true) ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * ¿Está en el formato viejo (key=>true con códigos en plano)?
     */
    protected function isLegacyRecoveryFormat(array $stored): bool
    {
        if (!isset($stored['hashes']) || !is_array($stored['hashes'])) {
            // Formato viejo: keys son códigos en plano, values son true.
            return !empty($stored);
        }
        return false;
    }

    /**
     * Órdenes de compra generadas por el usuario.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}