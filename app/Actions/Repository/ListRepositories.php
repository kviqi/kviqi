<?php

namespace App\Actions\Repository;

use App\Actions\Repository\Data\RepositoryData;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Models\AiRepository;
use App\Models\User;
use Illuminate\Support\Collection;

class ListRepositories
{
    public function __construct(
        private readonly FindStackRepository $findStackRepository,
    ) {}

    /**
     * The actor's stack repositories, by name, with the containers each is linked to.
     *
     * @return Collection<int, RepositoryData>
     */
    public function handle(User $actor): Collection
    {
        return $this->findStackRepository->forStack((int) $actor->stack_id)
            ->with('containerLinks.container')
            ->orderBy('name')
            ->get()
            ->map(fn (AiRepository $repository): RepositoryData => RepositoryData::fromModel($repository))
            ->values();
    }
}
