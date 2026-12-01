<?php

namespace App\Http\Controllers\Api;

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\AgentApproval\Data\ApproveAgentActionData;
use App\Actions\AgentApproval\Data\ProposedFileTextData;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\GetProposedFileText;
use App\Http\Controllers\Controller;
use App\Models\AiApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AgentApprovalController extends Controller
{
    public function __construct(
        private readonly ApproveAgentAction $approveAgentAction,
        private readonly DenyAgentAction $denyAgentAction,
    ) {}

    /** Approve an agent's proposal, which runs its stored action as you. Proposed tasks may come with your edits. The status says how it went. */
    public function approve(ApproveAgentActionData $data, AiApproval $approval, Request $request): AgentApprovalData
    {
        Gate::authorize('decide', $approval);

        return $this->approveAgentAction->handle($request->user(), $approval, $data);
    }

    /** The whole text of the file an approval would save, to read before approving it. */
    public function file(AiApproval $approval, GetProposedFileText $getProposedFileText): ProposedFileTextData
    {
        Gate::authorize('viewProposedFile', $approval);

        return $getProposedFileText->handle($approval);
    }

    /** Deny an agent's proposal. Nothing changes. */
    public function deny(AiApproval $approval, Request $request): AgentApprovalData
    {
        Gate::authorize('decide', $approval);

        return $this->denyAgentAction->handle($request->user(), $approval);
    }
}
