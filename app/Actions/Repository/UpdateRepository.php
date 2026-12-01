<?php

namespace App\Actions\Repository;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Repository\Data\RepositoryData;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Actions\Repository\Helpers\BuildRepositoryAttributes;
use App\Actions\Repository\Helpers\EnsureRepositoryNameAvailable;
use App\Models\AiRepository;
use Illuminate\Validation\ValidationException;

class UpdateRepository
{
    public function __construct(
        private readonly BuildRepositoryAttributes $buildRepositoryAttributes,
        private readonly EnsureRepositoryNameAvailable $ensureRepositoryNameAvailable,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Change a repository's name, remote, default branch, or commands.
     *
     * @throws ValidationException when another repository in the stack has the new name
     */
    public function handle(AiRepository $repository, UpsertRepositoryData $data): RepositoryData
    {
        $attributes = $this->buildRepositoryAttributes->handle($data);

        $this->ensureRepositoryNameAvailable->handle($repository->stack_id, $attributes['name'], $repository->id);

        $repository->update($attributes);

        $this->broadcastStackChange->forStackId($repository->stack_id, 'repository', $repository->public_id);

        return RepositoryData::fromModel($repository);
    }
}
