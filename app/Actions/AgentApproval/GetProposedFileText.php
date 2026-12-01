<?php

namespace App\Actions\AgentApproval;

use App\Actions\AgentApproval\Data\ProposedFileTextData;
use App\Enums\AgentApprovalKind;
use App\Models\AiApproval;
use Illuminate\Validation\ValidationException;

class GetProposedFileText
{
    /**
     * The whole text of the file a `save_project_file` approval would save, for its requester
     * to read before approving: the card carries only its start (`ProposedFileData`). Callers
     * check the person may (`AiApprovalPolicy::viewProposedFile()`).
     *
     * @throws ValidationException when the approval saves no file
     */
    public function handle(AiApproval $approval): ProposedFileTextData
    {
        if ($approval->kind !== AgentApprovalKind::SaveProjectFile) {
            throw ValidationException::withMessages(['approval' => ['This approval saves no file.']]);
        }

        return new ProposedFileTextData(
            name: (string) ($approval->action['name'] ?? ''),
            content: (string) ($approval->action['content'] ?? ''),
        );
    }
}
