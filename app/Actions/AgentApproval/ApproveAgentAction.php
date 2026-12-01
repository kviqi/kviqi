<?php

namespace App\Actions\AgentApproval;

use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\AgentApproval\Data\ApproveAgentActionData;
use App\Actions\AgentApproval\Data\ProposedSubtaskData;
use App\Actions\AgentApproval\Helpers\CanonicalAgentAction;
use App\Actions\AgentApproval\Helpers\CarryOutAgentAction;
use App\Actions\AgentApproval\Helpers\DecidePendingApproval;
use App\Actions\AgentConnection\Helpers\ContinueAfterOutsideCall;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveAgentAction
{
    public function __construct(
        private readonly DecidePendingApproval $decidePendingApproval,
        private readonly CanonicalAgentAction $canonicalAgentAction,
        private readonly CarryOutAgentAction $carryOutAgentAction,
        private readonly ContinueAfterOutsideCall $continueAfterOutsideCall,
    ) {}

    /**
     * Run exactly the stored action, as the approver and with their permissions now, through
     * `CarryOutAgentAction`. The action runs in its own savepoint: when the approver may
     * no longer do it, or it no longer fits the task or container, nothing of it is kept and the
     * approval is marked `failed` with the reason. A pending approval past its expiry does not run.
     *
     * An approved call to an outside tool then starts a short run of the agent with the tool's
     * answer (`ContinueAfterOutsideCall`).
     *
     * A `create_tasks` approval may be approved with the approver's own edited list ("Edit
     * first"): it creates those tasks instead of the proposed ones. The stored action and its
     * hash stay as proposed, and the hash is still checked.
     *
     * @param  User  $approver  the approval's requester, as its route binding and policy checked them
     *
     * @throws ValidationException when it was already decided, or the edits do not fit the approval;
     *                             either way it stays as it was
     */
    public function handle(User $approver, AiApproval $approval, ?ApproveAgentActionData $data = null): AgentApprovalData
    {
        $editedTasks = $data?->tasks;

        if ($editedTasks !== null) {
            $this->ensureEditsFit($approval, $editedTasks);
        }

        $decided = $this->decidePendingApproval->handle($approver, $approval, function (AiApproval $approval, ?Task $task) use ($approver, $editedTasks): array {
            try {
                return [AgentApprovalStatus::Approved, DB::transaction(fn (): string => $this->run($approver, $approval, $task, $editedTasks))];
            } catch (AuthorizationException $exception) {
                return [AgentApprovalStatus::Failed, $exception->getMessage()];
            } catch (ValidationException $exception) {
                return [AgentApprovalStatus::Failed, (string) (collect($exception->errors())->flatten()->first() ?? $exception->getMessage())];
            }
        });

        if ($decided->kind === AgentApprovalKind::OutsideTool && $decided->status === AgentApprovalStatus::Approved) {
            $this->continueAfterOutsideCall->handle($approval->fresh() ?? $approval);
        }

        return $decided;
    }

    /**
     * Edits are only for `create_tasks`, and never add tasks to what was proposed. That at
     * least one is kept, `ApproveAgentActionData` validates.
     *
     * @param  array<int, ProposedSubtaskData>  $editedTasks
     *
     * @throws ValidationException
     */
    private function ensureEditsFit(AiApproval $approval, array $editedTasks): void
    {
        if ($approval->kind !== AgentApprovalKind::CreateTasks) {
            throw ValidationException::withMessages([
                'tasks' => ['Only proposed tasks can be edited before they are approved.'],
            ]);
        }

        $proposedCount = count($approval->action['tasks'] ?? []);

        if (count($editedTasks) > $proposedCount) {
            throw ValidationException::withMessages([
                'tasks' => ["Keep between 1 and {$proposedCount} of the proposed tasks."],
            ]);
        }
    }

    /**
     * @param  array<int, ProposedSubtaskData>|null  $editedTasks
     * @return string what was done, for the approval and the conversation
     *
     * @throws AuthorizationException when the approver may no longer change the task or add to the container
     * @throws ValidationException when the action changed since it was proposed, or no longer fits the task or container
     */
    private function run(User $approver, AiApproval $approval, ?Task $task, ?array $editedTasks): string
    {
        $action = $approval->action;

        if (! hash_equals($approval->action_hash, $this->canonicalAgentAction->hash($action))) {
            throw ValidationException::withMessages([
                'approval' => ['The change no longer matches what was proposed, so it was not made. Ask the agent to propose it again.'],
            ]);
        }

        return $this->carryOutAgentAction->handle(
            $approver,
            $approval->loadMissing('agent.user')->agent->user ?? throw new AuthorizationException('The agent that proposed this is gone.'),
            AiRun::query()->withoutGlobalScope('stack')->findOrFail($approval->run_id),
            $approval->kind,
            $editedTasks !== null ? [...$action, 'tasks' => ProposedSubtaskData::toStoredList($editedTasks)] : $action,
            $task,
            $approval,
        );
    }
}
