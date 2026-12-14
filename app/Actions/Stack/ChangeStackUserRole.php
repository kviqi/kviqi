<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\ChangeStackUserRoleData;
use App\Actions\Stack\Data\StackUserData;
use App\Actions\Stack\Helpers\EnsureAnotherStackAdmin;
use App\Actions\Stack\Helpers\FindStackMember;
use App\Enums\StackRole;
use App\Jobs\CleanUpAfterBecomingGuestJob;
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
     * Change someone's role: admin, member or guest. The last admin stays an admin. Someone made
     * a guest leaves the chats and channels outside the projects they are a member of, and their
     * routines pause and their scheduled agent follow-ups and runs are cancelled, in a queued job
     * once the change is committed (`CleanUpAfterBecomingGuestJob`). Starting any of them checks the role again, so nothing starts in between.
     *
     * @throws ValidationException
     */
    public function handle(User $admin, ChangeStackUserRoleData $data): StackUserData
    {
        return DB::transaction(function () use ($admin, $data): StackUserData {
            $member = $this->findStackMember->handle($admin, $data->email);

            if ($data->stack_role !== StackRole::Admin) {
                $this->ensureAnotherStackAdmin->handle($member);
            }

            $becomesGuest = $data->stack_role === StackRole::Guest && $member->stack_role !== StackRole::Guest;

            $member->update(['stack_role' => $data->stack_role]);

            if ($becomesGuest) {
                // Queued after commit: leaving chats and cancelling runs broadcast and tell
                // runtimes, which must not happen for a change that is rolled back, and a
                // failure there is retried instead of failing the role change.
                CleanUpAfterBecomingGuestJob::dispatch($member->id)->afterCommit();
            }

            return StackUserData::fromModel($member);
        });
    }
}
