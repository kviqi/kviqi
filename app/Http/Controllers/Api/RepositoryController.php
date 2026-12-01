<?php

namespace App\Http\Controllers\Api;

use App\Actions\GitHub\Data\GitHubRepositoryData;
use App\Actions\GitHub\ListGitHubRepositories;
use App\Actions\Repository\CreateRepository;
use App\Actions\Repository\Data\ContainerRepositoryData;
use App\Actions\Repository\Data\LinkContainerRepositoryData;
use App\Actions\Repository\Data\RepositoryData;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Actions\Repository\DeleteRepository;
use App\Actions\Repository\GetContainerRepository;
use App\Actions\Repository\LinkContainerRepository;
use App\Actions\Repository\ListRepositories;
use App\Actions\Repository\UnlinkContainerRepository;
use App\Actions\Repository\UpdateRepository;
use App\Http\Controllers\Controller;
use App\Models\AiRepository;
use App\Models\Container;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class RepositoryController extends Controller
{
    public function __construct(
        private readonly ListRepositories $listRepositories,
        private readonly ListGitHubRepositories $listGitHubRepositories,
        private readonly CreateRepository $createRepository,
        private readonly UpdateRepository $updateRepository,
        private readonly DeleteRepository $deleteRepository,
        private readonly GetContainerRepository $getContainerRepository,
        private readonly LinkContainerRepository $linkContainerRepository,
        private readonly UnlinkContainerRepository $unlinkContainerRepository,
    ) {}

    /**
     * List the stack's repositories.
     *
     * @return Collection<int, RepositoryData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', AiRepository::class);

        return $this->listRepositories->handle($request->user());
    }

    /**
     * List the repositories the stack's GitHub token can read, to pick from when adding one.
     *
     * @return list<GitHubRepositoryData>
     */
    public function github(Request $request): array
    {
        Gate::authorize('create', AiRepository::class);

        return $this->listGitHubRepositories->handle($request->user());
    }

    /** Add a repository to the stack. */
    public function store(UpsertRepositoryData $data, Request $request): RepositoryData
    {
        Gate::authorize('create', AiRepository::class);

        return $this->createRepository->handle($request->user(), $data);
    }

    /** Update a repository. */
    public function update(UpsertRepositoryData $data, AiRepository $repository): RepositoryData
    {
        Gate::authorize('update', $repository);

        return $this->updateRepository->handle($repository, $data);
    }

    /** Delete a repository. */
    public function destroy(AiRepository $repository): Response
    {
        Gate::authorize('delete', $repository);

        $this->deleteRepository->handle($repository);

        return response()->noContent();
    }

    /** Return a container's linked repository and the repositories to pick from. */
    public function showContainer(Container $container): ContainerRepositoryData
    {
        Gate::authorize('update', $container);

        return $this->getContainerRepository->handle($container);
    }

    /** Link a repository to a container. */
    public function link(LinkContainerRepositoryData $data, Container $container): ContainerRepositoryData
    {
        Gate::authorize('update', $container);

        return $this->linkContainerRepository->handle($container, $data);
    }

    /** Remove a container's repository link. */
    public function unlink(Container $container): ContainerRepositoryData
    {
        Gate::authorize('update', $container);

        return $this->unlinkContainerRepository->handle($container);
    }
}
