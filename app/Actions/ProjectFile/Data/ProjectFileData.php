<?php

namespace App\Actions\ProjectFile\Data;

use App\Actions\ProjectFile\Helpers\ProjectFileFormats;
use App\Actions\Task\Data\TaskAssigneeData;
use App\Enums\ProjectFilePreview;
use App\Enums\ProjectFileReader;
use App\Enums\ProjectFileStatus;
use App\Models\ProjectFile;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file on a project, as `viewer` sees it: what it is, its current version's type and size,
 * where it was added (a task, and a comment on it), and what kviqi read from it: its `status`
 * and `summary`, whose first line is `summary_first_line`, how it read it (`reader`), and, for a
 * file with no text, why (`unreadable_reason`). `preview` says how it can be shown:
 * from its text (`files.text`), or in the browser from `preview_url` (PDFs and images). Anyone
 * who gets it may rename it and add versions; `can_delete` is for its uploader, the person an
 * agent saved it for (`requested_by`), and stack admins.
 */
#[TypeScript]
class ProjectFileData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $container_public_id,
        public readonly string $container_name,
        public readonly ProjectFileStatus $status,
        public readonly ?ProjectFileReader $reader,
        public readonly ?string $unreadable_reason,
        public readonly ?string $summary,
        public readonly ?string $summary_first_line,
        public readonly ?string $mime_type,
        public readonly int $size,
        public readonly int $version_number,
        public readonly ?TaskAssigneeData $uploaded_by,
        public readonly ?TaskAssigneeData $requested_by,
        public readonly ?string $task_public_id,
        public readonly ?string $task_title,
        public readonly ?string $comment_public_id,
        public readonly string $created_at,
        public readonly string $updated_at,
        public readonly ?ProjectFilePreview $preview,
        public readonly ?string $preview_url,
        public readonly bool $can_delete,
    ) {}

    /**
     * Expects `container`, `uploader`, `currentVersion`, `task` and `comment` loaded.
     */
    public static function fromModel(ProjectFile $file, User $viewer): self
    {
        $version = $file->currentVersion;
        $summary = $file->summary === null ? null : trim($file->summary);
        $preview = $version === null ? null : app(ProjectFileFormats::class)->preview($version->mime_type, $file->name);

        return new self(
            public_id: $file->public_id,
            name: $file->name,
            container_public_id: $file->container->public_id,
            container_name: $file->container->name,
            status: $file->status,
            reader: $file->reader,
            unreadable_reason: $file->unreadable_reason,
            summary: $summary,
            summary_first_line: $file->summaryFirstLine(),
            mime_type: $version?->mime_type,
            size: $version->size ?? 0,
            version_number: $version->number ?? 0,
            uploaded_by: $file->uploader === null ? null : TaskAssigneeData::fromModel($file->uploader),
            requested_by: $file->requester === null ? null : TaskAssigneeData::fromModel($file->requester),
            task_public_id: $file->task?->public_id,
            task_title: $file->task?->title,
            comment_public_id: $file->comment?->public_id,
            created_at: $file->created_at->toIso8601String(),
            updated_at: $file->updated_at->toIso8601String(),
            preview: $preview,
            preview_url: $preview?->isInline() ? route('files.download', ['file' => $file->public_id, 'inline' => 1]) : null,
            can_delete: $file->isDeletableBy($viewer),
        );
    }

    /**
     * The relations `fromModel()` reads.
     *
     * @return list<string>
     */
    public static function relations(): array
    {
        return ['container', 'uploader', 'requester', 'currentVersion', 'task:id,public_id,title', 'comment:id,public_id'];
    }
}
