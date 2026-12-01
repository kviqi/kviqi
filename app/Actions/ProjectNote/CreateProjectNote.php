<?php

namespace App\Actions\ProjectNote;

use App\Actions\ProjectNote\Data\CreateProjectNoteData;
use App\Actions\ProjectNote\Helpers\BroadcastProjectNoteChange;
use App\Actions\ProjectNote\Helpers\GenerateProjectNotePublicId;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateProjectNote
{
    public function __construct(
        private readonly GenerateProjectNotePublicId $generatePublicId,
        private readonly BroadcastProjectNoteChange $broadcast,
    ) {}

    /**
     * Post a note on a project's notice board. Only projects have one.
     *
     * @throws ValidationException
     */
    public function handle(User $author, Container $container, CreateProjectNoteData $data): ProjectNote
    {
        if ($container->type !== ContainerType::Project) {
            throw ValidationException::withMessages([
                'body' => ['Only a project has a notice board.'],
            ]);
        }

        $note = ProjectNote::create([
            'public_id' => $this->generatePublicId->handle(),
            'container_id' => $container->id,
            'user_id' => $author->id,
            'body' => trim($data->body),
            'pinned_at' => $data->pinned ? now() : null,
        ]);
        $this->broadcast->handle($author, $note->setRelation('container', $container));

        return $note;
    }
}
