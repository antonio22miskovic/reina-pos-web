<?php

namespace App\Http\Controllers\Api;

use App\Actions\Users\RegisterUserAction;
use App\Domain\Exceptions\UserRegistrationException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\TrialIssuedNotification;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Endpoints de autenticación para el dashboard del usuario (apps/app).
 *
 * Tokens Sanctum personales con lifetime de 1 año (configurable en sanctum.php).
 */
class AuthController extends Controller
{
    use ApiResponseTrait;

    /**
     * POST /api/auth/register
     */
    public function register(Request $request, RegisterUserAction $action): JsonResponse
    {
        $data = $request->validate([
            'name'     => 'required|string|min:2|max:120',
            'email'    => 'required|email|max:160',
            'password' => 'required|string|min:8|max:120',
        ]);

        try {
            $result = $action->execute($data['name'], $data['email'], $data['password']);
        } catch (UserRegistrationException $e) {
            return $this->error(
                message: $e->getMessage(),
                code: 422,
                errors: ['email' => [$e->getMessage()]],
            );
        }

        /** @var User $user */
        $user    = $result['user'];
        $license = $result['license'];

        // Enviar email con la trial_key visible (Fase 2 B4).
        $user->notify(new TrialIssuedNotification($license));

        $token = $user->createToken('app', ['*'], now()->addYear())->plainTextToken;

        return $this->success(
            data: [
                'token' => $token,
                'user'  => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $user->role,
                ],
                'license' => [
                    'key'        => $license->key,
                    'status'     => $license->status,
                    'plan_code'  => $license->plan->code,
                    'plan_name'  => $license->plan->name,
                    'issued_at'  => $license->issued_at?->toIso8601String(),
                    'expires_at' => $license->expires_at?->toIso8601String(),
                    'is_lifetime' => $license->status === \App\Models\License::STATUS_LIFETIME,
                ],
            ],
            message: '¡Bienvenido a Reina POS! Tu trial de 30 días está activo.',
            code: 201,
        );
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email|max:160',
            'password' => 'required|string|max:120',
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->error(
                message: 'Credenciales inválidas.',
                code: 401,
                errors: ['email' => ['Las credenciales no coinciden.']],
            );
        }

        // Revocar tokens previos (un dispositivo a la vez, opcional).
        // $user->tokens()->delete();

        $token = $user->createToken('app', ['*'], now()->addYear())->plainTextToken;

        $license = $user->activeLicense;

        return $this->success(
            data: [
                'token' => $token,
                'user'  => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $user->role,
                ],
                'license' => $license ? [
                    'key'        => $license->key,
                    'status'     => $license->status,
                    'plan_code'  => $license->plan->code,
                    'plan_name'  => $license->plan->name,
                    'issued_at'  => $license->issued_at?->toIso8601String(),
                    'expires_at' => $license->expires_at?->toIso8601String(),
                    'is_lifetime' => $license->status === \App\Models\License::STATUS_LIFETIME,
                ] : null,
            ],
            message: 'Sesión iniciada.',
        );
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->success(message: 'Sesión cerrada.');
    }

    /**
     * POST /api/auth/session-login
     *
     * Crea una sesión web (cookie) para que el usuario quede logueado
     * en el admin Livewire (/admin). Endpoint usado desde el frontend Nuxt
     * después del registro o login para no tener que volver a loguear.
     */
    public function sessionLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->error(
                message: 'Credenciales inválidas.',
                code: 401,
            );
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->success(
            data: ['admin_url' => '/admin'],
            message: 'Sesión web iniciada.',
        );
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->success([
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
        ], message: 'OK');
    }
}