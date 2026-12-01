<?php

namespace App\Actions\Fortify;

use App\Actions\Stack\Data\RegisterUserData;
use App\Actions\Stack\RegisterUser;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly RegisterUser $registerUser,
    ) {}

    /**
     * Validate and create a newly registered user account (no workspace yet).
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $result = $this->registerUser->handle(RegisterUserData::from([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]));

        return $result;
    }
}
