<?php

namespace App\Http\Controllers\Api;

use App\Actions\StatusSet\CreateStatus;
use App\Actions\StatusSet\CreateStatusSet;
use App\Actions\StatusSet\Data\ReorderStatusesData;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Actions\StatusSet\Data\UpsertStatusData;
use App\Actions\StatusSet\Data\UpsertStatusSetData;
use App\Actions\StatusSet\DeleteStatus;
use App\Actions\StatusSet\DeleteStatusSet;
use App\Actions\StatusSet\ListStatusSets;
use App\Actions\StatusSet\ReorderStatuses;
use App\Actions\StatusSet\UpdateStatus;
use App\Actions\StatusSet\UpdateStatusSet;
use App\Http\Controllers\Controller;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class StatusSetController extends Controller
{
    public function __construct(
        private readonly ListStatusSets $listStatusSets,
        private readonly CreateStatusSet $createStatusSet,
        private readonly UpdateStatusSet $updateStatusSet,
        private readonly DeleteStatusSet $deleteStatusSet,
        private readonly CreateStatus $createStatus,
        private readonly UpdateStatus $updateStatus,
        private readonly DeleteStatus $deleteStatus,
        private readonly ReorderStatuses $reorderStatuses,
    ) {}

    /**
     * Return all status sets with their statuses.
     *
     * @return Collection<int, StatusSetData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('manage-status-sets');

        return $this->listStatusSets->handle($request->user(), withContainers: true);
    }

    /** Create a new status set. */
    public function store(UpsertStatusSetData $data, Request $request): StatusSetData
    {
        Gate::authorize('manage-status-sets');

        return $this->createStatusSet->handle($request->user(), $data);
    }

    /** Update a status set. */
    public function update(UpsertStatusSetData $data, StatusSet $statusSet): StatusSetData
    {
        Gate::authorize('manage-status-sets');

        return $this->updateStatusSet->handle($statusSet, $data);
    }

    /** Delete a status set. */
    public function destroy(StatusSet $statusSet): Response
    {
        Gate::authorize('manage-status-sets');

        $this->deleteStatusSet->handle($statusSet);

        return response()->noContent();
    }

    /** Add a status to a set. */
    public function storeStatus(UpsertStatusData $data, StatusSet $statusSet): StatusData
    {
        Gate::authorize('manage-status-sets');

        return $this->createStatus->handle($statusSet, $data);
    }

    /** Update a status. */
    public function updateStatus(UpsertStatusData $data, Status $status): StatusData
    {
        Gate::authorize('manage-status-sets');

        return $this->updateStatus->handle($status, $data);
    }

    /** Reorder statuses and move them between Open, Active, and Done. */
    public function reorderStatuses(ReorderStatusesData $data, StatusSet $statusSet): StatusSetData
    {
        Gate::authorize('manage-status-sets');

        return $this->reorderStatuses->handle($statusSet, $data);
    }

    /** Delete a status. */
    public function destroyStatus(Status $status): Response
    {
        Gate::authorize('manage-status-sets');

        $this->deleteStatus->handle($status);

        return response()->noContent();
    }
}
