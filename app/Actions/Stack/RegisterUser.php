<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\RegisterUserData;
use App\Actions\Stack\Helpers\SignUpPolicy;
use App\Enums\StackRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RegisterUser
{
    public function __construct(
        private readonly SignUpPolicy $signUpPolicy,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(RegisterUserData $data): User
    {
        $this->signUpPolicy->ensureCanRegister($data->email);

        return User::create([
            'name' => $data->name,
            'email' => strtolower($data->email),
            'password' => $data->password,
            'stack_role' => StackRole::Member,
        ]);
    }
}
