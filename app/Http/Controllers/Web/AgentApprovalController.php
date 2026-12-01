<?php

namespace App\Http\Controllers\Web;

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\AgentApproval\Data\ApproveAgentActionData;
use App\Actions\AgentApproval\Data\ProposedFileTextData;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\GetProposedFileText;
use App\Enums\AgentApprovalStatus;
use App\Http\Controllers\Controller;
use App\Models\AiApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AgentApprovalController extends Controller
{
    public function __construct(
        private readonly ApproveAgentAction $approveAgentAction,
        private readonly DenyAgentAction $denyAgentAction,
    ) {}

    /** Approve an agent's proposal, which runs its stored action as you. Proposed tasks may come with your edits. */
    public function approve(ApproveAgentActionData $data, AiApproval $approval, Request $request): RedirectResponse
    {
        Gate::authorize('decide', $approval);

        $result = $this->approveAgentAction->handle($request->user(), $approval, $data);

        return $this->flashOutcome($result, AgentApprovalStatus::Approved, __('Approved: :result.', ['result' => $result->result_message]));
    }

    /** The whole text of the file an approval would save, to read before approving it. */
    public function file(AiApproval $approval, GetProposedFileText $getProposedFileText): ProposedFileTextData
    {
        Gate::authorize('viewProposedFile', $approval);

        return $getProposedFileText->handle($approval);
    }

    /** Deny an agent's proposal. Nothing changes. */
    public function deny(AiApproval $approval, Request $request): RedirectResponse
    {
        Gate::authorize('decide', $approval);

        $result = $this->denyAgentAction->handle($request->user(), $approval);

        return $this->flashOutcome($result, AgentApprovalStatus::Denied, __('Denied.'));
    }

    /** Toast the decision: the success message when it went as asked, otherwise its result, such as why it failed. */
    private function flashOutcome(AgentApprovalData $result, AgentApprovalStatus $asked, string $successMessage): RedirectResponse
    {
        Inertia::flash('toast', $result->status === $asked
            ? ['type' => 'success', 'message' => $successMessage]
            : ['type' => 'error', 'message' => (string) $result->result_message]);

        return redirect()->back();
    }
}
