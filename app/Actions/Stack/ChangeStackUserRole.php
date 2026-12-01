<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\ChangeStackUserRoleData;
use App\Actions\Stack\Data\StackUserData;
use App\Actions\Stack\Helpers\EnsureAnotherStackAdmin;
use App\Actions\Stack\Helpers\FindStackMember;
use App\Enums\StackRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeStackUserRole
{
    public function __construct(
        private readonly FindStackMember $findStackMember,
        private readonly EnsureAnotherStackAdmin $ensureAnotherStackAdmin,
    ) {}

    /**
     * Make a member an admin, or an admin a member. The last admin stays an admin.
     *
     * @throws ValidationException
     */
    public function handle(User $admin, ChangeStackUserRoleData $data): StackUserData
    {
        return DB::transaction(function () use ($admin, $data): StackUserData {
            $member = $this->findStackMember->handle($admin, $data->email);

            if ($data->stack_role === StackRole::Member) {
                $this->ensureAnotherStackAdmin->handle($member);
            }

            $member->update(['stack_role' => $data->stack_role]);

            return StackUserData::fromModel($member);
        });
    }
}
