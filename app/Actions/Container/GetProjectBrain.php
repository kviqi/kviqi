<?php

namespace App\Actions\Container;

use App\Actions\ProjectNote\ListProjectNotes;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\User;

class GetProjectBrain
{
    /** How many notice board notes it gives, pinned ones first. */
    private const int MAX_NOTES = 10;

    /** How many of its newest files it lists. */
    public const int MAX_FILES = 30;

    public function __construct(
        private readonly GetContainer $getContainer,
        private readonly GetProjectOverview $getProjectOverview,
        private readonly ListProjectNotes $listProjectNotes,
        private readonly ListProjectActivity $listProjectActivity,
        private readonly GetProjectChannel $getProjectChannel,
    ) {}

    /**
     * Everything an AI needs to answer "how is this project doing?" in one read: the project, its
     * progress and what needs attention, its notice board, what changed lately, its channel, and its
     * newest files with the first line of their summaries, to search and read with the file tools.
     * Sprints and lists have no notice board or channel.
     * The caller must already know the viewer may see the project.
     *
     * @return array<string, mixed>
     */
    public function handle(Container $project, User $viewer): array
    {
        $brain = [
            'project' => $this->getContainer->handle($project)->toArray(),
            'progress' => $this->getProjectOverview->handle($project)->toArray(),
            'recent_activity' => $this->listProjectActivity->handle($project)->toArray(),
            'files' => $this->files($project),
        ];

        if ($project->type === ContainerType::Project) {
            $channel = $this->getProjectChannel->handle($project);
            $brain['notice_board'] = $this->listProjectNotes->handle($project, $viewer, limit: self::MAX_NOTES)->toArray();
            $brain['channel'] = $channel === null ? null : [
                'id' => $channel->public_id,
                'name' => $channel->title,
                'you_are_in_it' => $channel->hasParticipant($viewer),
            ];
        }

        return $brain;
    }

    /**
     * The project's newest files, in short. A file kviqi couldn't read says why.
     *
     * @return list<array{id: string, name: string, type: string|null, status: string, summary: string|null, unreadable_reason: string|null, added_at: string}>
     */
    private function files(Container $project): array
    {
        return array_values(ProjectFile::query()
            ->withoutGlobalScope('stack')
            ->select(['id', 'public_id', 'name', 'current_version_id', 'status', 'summary', 'unreadable_reason', 'created_at'])
            ->with('currentVersion:id,mime_type')
            ->where('container_id', $project->id)
            ->latest()
            ->orderByDesc('id')
            ->limit(self::MAX_FILES)
            ->get()
            ->map(fn (ProjectFile $file): array => [
                'id' => $file->public_id,
                'name' => $file->name,
                'type' => $file->currentVersion?->mime_type,
                'status' => $file->status->value,
                'summary' => $file->summaryFirstLine(),
                'unreadable_reason' => $file->unreadable_reason,
                'added_at' => $file->created_at->toIso8601String(),
            ])
            ->all());
    }
}
