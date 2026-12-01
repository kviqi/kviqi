<?php

namespace App\Http\Controllers\Api;

use App\Actions\Container\ChangeContainerDefaultView;
use App\Actions\Container\CreateContainer;
use App\Actions\Container\Data\ChangeContainerDefaultViewData;
use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\Data\ContainerTaskFilterData;
use App\Actions\Container\Data\CreateContainerData;
use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Container\Data\UpdateContainerData;
use App\Actions\Container\DeleteContainer;
use App\Actions\Container\GetContainer;
use App\Actions\Container\ListContainers;
use App\Actions\Container\ListContainerStatuses;
use App\Actions\Container\SyncContainerUsers;
use App\Actions\Container\UpdateContainer;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\Task\Data\ContainerTaskData;
use App\Actions\Task\ListContainerTasks;
use App\Enums\ContainerType;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\ContainerSavedView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelData\DataCollection;

class ContainerController extends Controller
{
    public function __construct(
        private readonly ListContainers $listContainers,
        private readonly GetContainer $getContainer,
        private readonly ListContainerStatuses $listContainerStatuses,
        private readonly CreateContainer $createContainer,
        private readonly UpdateContainer $updateContainer,
        private readonly ChangeContainerDefaultView $changeContainerDefaultView,
        private readonly DeleteContainer $deleteContainer,
        private readonly SyncContainerUsers $syncContainerUsers,
        private readonly ListContainerTasks $listContainerTasks,
    ) {}

    /**
     * Return all containers, optionally filtered by type.
     *
     * @return Collection<int, ContainerData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', Container::class);

        $type = $request->query('type')
            ? ContainerType::from($request->query('type'))
            : null;

        return $this->listContainers->handle($request->user(), $type);
    }

    /** Return a single container. */
    public function show(Request $request, Container $container): ContainerData
    {
        Gate::authorize('view', $container);

        return $this->getContainer->handle($container);
    }

    /**
     * Return the statuses of the container's status set.
     *
     * @return DataCollection<int, StatusData>
     */
    public function statuses(Container $container): DataCollection
    {
        Gate::authorize('view', $container);

        return $this->listContainerStatuses->handle($container);
    }

    /**
     * Return board rows for a container.
     *
     * @return DataCollection<int, ContainerTaskData>
     */
    public function tasks(Container $container, Request $request): DataCollection
    {
        Gate::authorize('view', $container);

        $includeSubtasks = filter_var($request->query('include_subtasks', false), FILTER_VALIDATE_BOOLEAN);
        $includeDone = filter_var($request->query('include_done', false), FILTER_VALIDATE_BOOLEAN);
        $savedView = $this->savedViewFromQuery($container, $request->query('view'));
        $filters = $savedView !== null
            ? ContainerTaskFilterData::from($savedView->filters ?? [])
            : null;

        return $this->listContainerTasks->handle($container, $request->user(), $includeSubtasks, $includeDone, $filters);
    }

    private function savedViewFromQuery(Container $container, mixed $publicId): ?ContainerSavedView
    {
        if (! is_string($publicId) || $publicId === '') {
            return null;
        }

        return $container->savedViews()->where('public_id', $publicId)->first();
    }

    /** Create a new container. */
    public function store(CreateContainerData $data, Request $request): ContainerData
    {
        Gate::authorize('create', Container::class);

        return $this->createContainer->handle($request->user(), $data);
    }

    /** Update a container. */
    public function update(UpdateContainerData $data, Container $container, Request $request): ContainerData
    {
        Gate::authorize('update', $container);

        return $this->updateContainer->handle($container, $data, $request->user());
    }

    /** Set the default view (list or board) for a container. */
    public function changeDefaultView(ChangeContainerDefaultViewData $data, Container $container): ContainerData
    {
        Gate::authorize('update', $container);

        return $this->changeContainerDefaultView->handle($container, $data);
    }

    /** Delete a container. */
    public function destroy(Container $container): Response
    {
        Gate::authorize('delete', $container);

        $this->deleteContainer->handle($container);

        return response()->noContent();
    }

    /** Sync users assigned to a container. */
    public function syncUsers(SyncContainerUsersData $data, Container $container, Request $request): ContainerData
    {
        Gate::authorize('syncUsers', $container);

        return $this->syncContainerUsers->handle($container, $data, $request->user());
    }
}
