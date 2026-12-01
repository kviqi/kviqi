<?php

namespace App\Actions\AgentApproval;

use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\AgentApproval\Helpers\DecidePendingApproval;
use App\Enums\AgentApprovalStatus;
use App\Models\AiApproval;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DenyAgentAction
{
    public function __construct(
        private readonly DecidePendingApproval $decidePendingApproval,
    ) {}

    /**
     * Record a denial. Nothing runs and nothing fails, and the conversation says "Denied".
     *
     * @param  User  $decider  the approval's requester, as its route binding and policy checked them
     *
     * @throws ValidationException when it was already decided
     */
    public function handle(User $decider, AiApproval $approval): AgentApprovalData
    {
        return $this->decidePendingApproval->handle($decider, $approval, fn (): array => [AgentApprovalStatus::Denied, 'Denied']);
    }
}
