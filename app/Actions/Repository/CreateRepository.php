<?php

namespace App\Actions\Repository;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Repository\Data\RepositoryData;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Actions\Repository\Helpers\BuildRepositoryAttributes;
use App\Actions\Repository\Helpers\EnsureRepositoryNameAvailable;
use App\Actions\Repository\Helpers\GenerateRepositoryPublicId;
use App\Models\AiRepository;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateRepository
{
    public function __construct(
        private readonly BuildRepositoryAttributes $buildRepositoryAttributes,
        private readonly EnsureRepositoryNameAvailable $ensureRepositoryNameAvailable,
        private readonly GenerateRepositoryPublicId $generateRepositoryPublicId,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Add a GitHub repository to the actor's stack.
     *
     * @throws ValidationException when the stack already has the repository
     */
    public function handle(User $actor, UpsertRepositoryData $data): RepositoryData
    {
        $stackId = (int) $actor->stack_id;
        $attributes = $this->buildRepositoryAttributes->handle($data);

        $this->ensureRepositoryNameAvailable->handle($stackId, $attributes['name']);

        $repository = AiRepository::create([
            ...$attributes,
            'public_id' => $this->generateRepositoryPublicId->handle(),
            'stack_id' => $stackId,
            'created_by' => $actor->id,
        ]);

        $this->broadcastStackChange->forStackId($stackId, 'repository', $repository->public_id);

        return RepositoryData::fromModel($repository);
    }
}
