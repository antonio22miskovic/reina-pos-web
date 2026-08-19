<?php

namespace App\Http\Controllers\Api;

use App\Actions\Licensing\GenerateDownloadLinkAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    use ApiResponseTrait;

    public function issueDownloadToken(Request $request, GenerateDownloadLinkAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        [$plain, $token] = $action->execute($user);

        $ttlHours = (int) config('reina.download_token_ttl_hours', 24);
        $url = url("/api/download/{$plain}");

        return $this->success([
            'token'         => $plain,
            'url'           => $url,
            'expires_at'    => $token->expires_at->toIso8601String(),
            'expires_in_hours' => $ttlHours,
        ], message: 'Token de descarga emitido.');
    }
}