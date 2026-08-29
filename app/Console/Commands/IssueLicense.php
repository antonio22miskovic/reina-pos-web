<?php

namespace App\Console\Commands;

use App\Actions\Licensing\GenerateSignedLicenseKey;
use App\Models\User;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Emite manualmente una licencia JWT firmada con la private.key de Reina POS.
 *
 * Espejo en PHP de `nexa-admin-tool/issue.js`.
 *
 * Uso:
 *   php artisan license:issue {email} --days=N
 *   php artisan license:issue {email} --days=0   (vitalicia)
 *
 * El JWT se imprime en stdout listo para copiar.
 */
#[AsCommand(name: 'license:issue')]
class IssueLicense extends Command
{
    protected $signature = 'license:issue {email : Email del usuario destinatario} {--days=30 : Días de validez. 0 = vitalicia (omite exp)}';
    protected $description = 'Emite una licencia JWT RS256 firmada con la private_key_pem configurada.';

    public function handle(GenerateSignedLicenseKey $keyGen): int
    {
        $email = $this->argument('email');
        $days  = (int) $this->option('days');

        if ($days < 0) {
            $this->error('--days debe ser >= 0 (0 = vitalicia)');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $this->error("No existe un usuario con email {$email}.");
            $this->line('Sugerencia: crea el usuario primero (register vía API) y volvé a correr el comando.');
            return self::FAILURE;
        }

        try {
            $jwt = $keyGen->execute($user, days: $days);
        } catch (\RuntimeException $e) {
            $this->error('Error generando licencia: ' . $e->getMessage());
            $this->line('Tip: ejecutá ./bin/setup-keys.sh para diagnosticar.');
            return self::FAILURE;
        }

        $this->line('');
        $this->line('── Licencia Reina POS ──────────────────────────────────────');
        $this->line($jwt);
        $this->line('────────────────────────────────────────────────────────────');
        $this->line('');
        $this->info("Email:  {$user->email}");
        $this->info('User:  ' . $user->id);
        $daysLabel = $days === 0 ? 'vitalicia (sin exp)' : (string) $days;
        $this->info('Días:  ' . $daysLabel);
        $this->info('Alg:   RS256');
        $this->info('Iss:   ' . config('reina.license.issuer', 'reina-pos-licensing'));

        return self::SUCCESS;
    }
}