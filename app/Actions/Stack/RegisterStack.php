<?php

namespace App\Actions\Stack;

use App\Actions\ApiToken\CreateApiToken;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\Stack\Data\CreateStackData;
use App\Actions\Stack\Data\RegisterStackData;
use App\Actions\Stack\Data\RegisterStackResultData;
use App\Actions\Stack\Data\RegisterUserData;

/**
 * @deprecated Use RegisterUser + CreateStack separately.
 */
class RegisterStack
{
    public function __construct(
        private readonly RegisterUser $registerUser,
        private readonly CreateApiToken $createApiToken,
        private readonly CreateStack $createStack,
    ) {}

    public function handle(RegisterStackData $data): RegisterStackResultData
    {
        $user = $this->registerUser->handle(RegisterUserData::from([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]));

        $stackResult = $this->createStack->handle(
            $user,
            CreateStackData::from(['stack_name' => $data->stack_name]),
        );

        $token = $this->createApiToken->handle(
            $user,
            new CreateApiTokenData(name: 'registration'),
        );

        return new RegisterStackResultData(
            token: $token->token,
            user: $stackResult->user,
            stack: $stackResult->stack,
            default_container: $stackResult->default_container,
        );
    }
}
