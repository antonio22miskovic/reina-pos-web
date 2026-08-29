<?php

namespace App\Console\Commands;

use App\Actions\Licensing\GenerateSignedLicenseKey;
use App\Models\License;
use App\Models\User;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Regenera licencias existentes como JWT firmados con la private.key actual.
 *
 * Escenario de uso: cuando se migra de HMAC a JWT, las licencias existentes
 * tienen una `key` que el desktop no puede verificar. Este comando las
 * regenera al formato nuevo, manteniendo `issued_at` y `expires_at` originales.
 *
 * Uso:
 *   php artisan license:reissue --email=usuario@example.com
 *   php artisan license:reissue --all
 */
#[AsCommand(name: 'license:reissue')]
class ReissueLicenses extends Command
{
    protected $signature = 'license:reissue {--email= : Email específico (opcional)} {--all : Regenera TODAS las licencias activas}';
    protected $description = 'Regenera licencias existentes con la private_key_pem actual (migración HMAC → JWT).';

    public function handle(GenerateSignedLicenseKey $keyGen): int
    {
        if (!$this->option('email') && !$this->option('all')) {
            $this->error('Especificá --email=<x@y.com> o --all.');
            return self::FAILURE;
        }

        $query = License::query()->with(['user', 'plan']);

        if ($this->option('email')) {
            $email = $this->option('email');
            $user = User::where('email', $email)->first();
            if (!$user) {
                $this->error("No existe usuario con email {$email}.");
                return self::FAILURE;
            }
            $query->where('user_id', $user->id);
        } else {
            // --all: sólo licencias activas (active o lifetime). No reissue revocadas ni expiradas.
            $query->whereIn('status', [License::STATUS_ACTIVE, License::STATUS_LIFETIME]);
        }

        $licenses = $query->get();
        if ($licenses->isEmpty()) {
            $this->warn('No hay licencias para regenerar.');
            return self::SUCCESS;
        }

        $count = 0;
        foreach ($licenses as $license) {
            $daysLeft = $license->expires_at
                ? max(0, (int) ceil((($license->expires_at->getTimestamp() - time()) / 86400)))
                : null;

            $newKey = $keyGen->execute(
                $license->user,
                days: $license->status === License::STATUS_LIFETIME ? null : $daysLeft
            );

            $oldKey = $license->key;
            $license->update(['key' => $newKey]);
            $count++;

            $this->line("✓ License #{$license->id} ({$license->user->email}, {$license->status}) regenerada.");
        }

        $this->info('');
        $this->info("Total: {$count} licencia(s) regenerada(s).");

        return self::SUCCESS;
    }
}