<?php

namespace App\Actions\Stack;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Stack\Data\CreateStackData;
use App\Actions\Stack\Data\CreateStackResultData;
use App\Actions\Stack\Data\StackData;
use App\Actions\Stack\Helpers\CreateStackDefaults;
use App\Actions\Stack\Helpers\SignUpPolicy;
use App\Actions\User\Data\UserData;
use App\Enums\StackRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStack
{
    public function __construct(
        private readonly CreateStackDefaults $createStackDefaults,
        private readonly SignUpPolicy $signUpPolicy,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, CreateStackData $data): CreateStackResultData
    {
        if ($user->hasStack()) {
            throw ValidationException::withMessages([
                'stack_name' => ['You already belong to a workspace.'],
            ]);
        }

        $this->signUpPolicy->ensureCanCreateStack($user);

        $result = DB::transaction(function () use ($user, $data): array {
            $defaults = $this->createStackDefaults->handle($data->stack_name, $user);

            $user->update([
                'stack_id' => $defaults['stack']->id,
                'stack_role' => StackRole::Admin,
            ]);

            return $defaults;
        });

        $user->refresh();
        $result['container']->load(['statusSet.statuses', 'users']);
        $result['container']->loadCount('tasks as tasks_count');

        return new CreateStackResultData(
            stack: StackData::fromModel($result['stack']),
            default_container: ContainerData::fromModel($result['container']),
            user: UserData::fromModel($user),
        );
    }
}
