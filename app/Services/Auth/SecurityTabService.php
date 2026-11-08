<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\PasswordPolicyService;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

/**
 * Data of Mes préférences ▸ Sécurité (password and 2FA parts), UI plan D1.3.
 * The TOTP secret is provisioned lazily when the 2FA part is shown.
 */
class SecurityTabService
{
    public const PARTS = ['password', '2fa'];

    public function __construct(private readonly PasswordPolicyService $policyService) {}

    /**
     * @return array{part: string, isExpired: bool, isFirstLogin: bool, policy: array<string, mixed>, qrSvg: ?string, secret: ?string, recoveryCodes: array<int, string>, require2fa: bool, user: User}
     */
    public function data(User $user, ?string $part, bool $expired): array
    {
        $part = in_array($part, self::PARTS, true) ? $part : 'password';
        $policy = $this->policyService->policyForUser($user);

        if ($part === '2fa' && empty($user->two_factor_secret)) {
            app(EnableTwoFactorAuthentication::class)($user);
            $user->refresh();
        }
        $hasSecret = $part === '2fa' && ! empty($user->two_factor_secret);

        return [
            'part' => $part,
            'isExpired' => $expired,
            'isFirstLogin' => ((int) ($user->P_NB_CONNECT ?? 0)) <= 1,
            'policy' => $policy,
            'qrSvg' => $hasSecret ? $user->twoFactorQrCodeSvg() : null,
            'secret' => $hasSecret ? decrypt($user->two_factor_secret) : null,
            'recoveryCodes' => ($part === '2fa' && $user->two_factor_confirmed_at)
                ? (array) json_decode(decrypt($user->two_factor_recovery_codes ?? '[]'), true)
                : [],
            'require2fa' => (bool) $policy['require_2fa'],
            'user' => $user,
        ];
    }
}
