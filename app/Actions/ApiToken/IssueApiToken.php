<?php

namespace App\Actions\ApiToken;

use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenResultData;
use App\Actions\ApiToken\Data\IssueApiTokenData;
use App\Actions\User\Helpers\FindSignInPerson;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class IssueApiToken
{
    public function __construct(
        private readonly CreateApiToken $createApiToken,
        private readonly TwoFactorAuthenticationProvider $twoFactorProvider,
        private readonly FindSignInPerson $findSignInPerson,
    ) {}

    /**
     * Verify the supplied credentials and, on success, issue a named API token.
     *
     * A deliberately identical error message is returned whether the user is not
     * found, is an agent or a connected tool, or the password does not match, preventing user enumeration.
     *
     * Accounts with two-factor authentication must also send a current code.
     *
     * @throws ValidationException when credentials or the two-factor code are invalid
     */
    public function handle(IssueApiTokenData $data): CreateApiTokenResultData
    {
        $user = $this->findSignInPerson->handle($data->email, $data->password);

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($user->hasEnabledTwoFactorAuthentication() && ! $this->hasValidTwoFactorCode($user, $data->two_factor_code)) {
            throw ValidationException::withMessages([
                'two_factor_code' => ['A valid two-factor code is required for this account.'],
            ]);
        }

        return $this->createApiToken->handle($user, new CreateApiTokenData(
            name: $data->device_name,
        ));
    }

    private function hasValidTwoFactorCode(User $user, ?string $code): bool
    {
        return $code !== null && $this->twoFactorProvider->verify(
            Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
            $code,
        );
    }
}
