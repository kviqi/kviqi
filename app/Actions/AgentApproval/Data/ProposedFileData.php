<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file an agent proposes to save (`save_project_file`), for its requester only: its name, the
 * project and task it goes to, whether it is a new version of the file of that name, its size in
 * bytes, and the start of its text exactly as it would be stored (`preview`, at most
 * `PREVIEW_BYTES`). When `truncated`, the whole text comes from the approval's file endpoint
 * (`inbox.approvals.file`), and must be read before approving.
 */
#[TypeScript]
class ProposedFileData extends Data
{
    public const int PREVIEW_BYTES = 4096;

    public function __construct(
        public readonly string $name,
        public readonly string $project_name,
        public readonly ?string $task_title,
        public readonly bool $is_new_version,
        public readonly int $size,
        public readonly string $preview,
        public readonly bool $truncated,
    ) {}

    /**
     * @param  array<string, mixed>  $action  as `ProposeAgentAction::saveFile()` stores it
     */
    public static function fromStored(array $action): self
    {
        $content = (string) ($action['content'] ?? '');
        $preview = mb_strcut($content, 0, self::PREVIEW_BYTES, 'UTF-8');

        return new self(
            name: (string) ($action['name'] ?? ''),
            project_name: (string) ($action['container']['name'] ?? ''),
            task_title: isset($action['task']['title']) ? (string) $action['task']['title'] : null,
            is_new_version: isset($action['file']['id']),
            size: strlen($content),
            preview: $preview,
            truncated: strlen($preview) < strlen($content),
        );
    }
}
