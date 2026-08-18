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
     * Verifica un recovery code y lo marca como usado.
     *
     * @return bool true si el código es válido y aún no fue usado.
     */
    public function verifyRecoveryCode(string $code): bool
    {
        $codes = $this->recoveryCodes();
        $code = strtolower(trim($code));
        if (!isset($codes[$code])) return false;
        unset($codes[$code]);
        $this->two_factor_recovery_codes = encrypt(json_encode($codes));
        $this->save();
        return true;
    }

    /**
     * Devuelve los recovery codes hasheados como array asociativo (codigo => true).
     *
     * @return array<string, bool>
     */
    public function recoveryCodes(): array
    {
        if (empty($this->two_factor_recovery_codes)) return [];
        $raw = decrypt($this->two_factor_recovery_codes);
        return json_decode($raw, true) ?? [];
    }

    /**
     * Genera y guarda un set nuevo de recovery codes.
     *
     * @return array<int, string> Los 8 códigos en texto plano (mostrar UNA vez).
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[strtolower(bin2hex(random_bytes(5)))] = true;
        }
        $this->two_factor_recovery_codes = encrypt(json_encode($codes));
        $this->save();

        // Devolvemos como array simple (las keys son los códigos, los values son true).
        return array_keys($codes);
    }

    /**
     * Órdenes de compra generadas por el usuario.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}