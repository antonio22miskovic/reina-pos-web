<?php

namespace App\Actions\Users;

use App\Actions\Licensing\IssueTrialLicenseAction;
use App\Domain\Exceptions\UserRegistrationException;
use App\Models\License;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registra un nuevo usuario y emite automáticamente su licencia trial (30 días).
 *
 * Reglas:
 *  - Email único. Si ya existe, lanza UserRegistrationException.
 *  - Password mínimo 8 caracteres.
 *  - Atómico: si la emisión de la licencia falla, el usuario no se crea.
 */
class RegisterUserAction
{
    public const MIN_PASSWORD_LENGTH = 8;

    public function execute(string $name, string $email, string $password): array
    {
        $name  = trim($name);
        $email = trim(strtolower($email));

        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw UserRegistrationException::passwordTooShort(self::MIN_PASSWORD_LENGTH);
        }

        if (User::where('email', $email)->exists()) {
            throw UserRegistrationException::emailAlreadyTaken($email);
        }

        return DB::transaction(function () use ($name, $email, $password) {
            $user = User::create([
                'name'     => $name,
                'email'    => $email,
                'password' => Hash::make($password),
                'role'     => 'user',
            ]);

            /** @var IssueTrialLicenseAction $trial */
            $trial = app(IssueTrialLicenseAction::class);
            $license = $trial->execute($user);

            // Tracking server-side: register_completed + trial_issued.
            app(\App\Actions\Tracking\ServerSideTracker::class)->track(
                eventName: 'register_completed',
                properties: [
                    'cohort_week' => \App\Actions\Tracking\ServerSideTracker::cohortWeek(),
                    'email_domain' => substr($email, strpos($email, '@') + 1),
                ],
                userId: $user->id,
            );
            app(\App\Actions\Tracking\ServerSideTracker::class)->track(
                eventName: 'trial_issued',
                properties: [
                    'license_id' => $license->id,
                    'cohort_week' => \App\Actions\Tracking\ServerSideTracker::cohortWeek(),
                ],
                userId: $user->id,
            );

            return [
                'user'    => $user,
                'license' => $license,
            ];
        });
    }
}