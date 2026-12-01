<?php

namespace App\Actions\ApiToken;

use App\Actions\ApiToken\Data\ApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenResultData;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class CreateApiToken
{
    /**
     * Create a new personal API token for the given user and return the plain-text token once.
     *
     * The plain-text value is only available in the returned result object; it cannot be
     * retrieved again after this call returns. Tokens expire after the configured lifetime.
     *
     * @throws ValidationException when the user is an agent or a connected tool, which cannot hold API tokens
     */
    public function handle(User $user, CreateApiTokenData $data): CreateApiTokenResultData
    {
        if (! $user->isPerson()) {
            throw ValidationException::withMessages([
                'name' => ['Agents and connected tools cannot have API tokens.'],
            ]);
        }

        $newToken = $user->createToken(
            $data->name,
            expiresAt: now()->addDays(config()->integer('sanctum.token_lifetime_days')),
        );

        /** @var PersonalAccessToken $accessToken */
        $accessToken = $newToken->accessToken;

        return new CreateApiTokenResultData(
            token: $newToken->plainTextToken,
            api_token: ApiTokenData::fromModel($accessToken),
        );
    }
}
