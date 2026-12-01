<?php

namespace App\Http\Controllers\Web;

use App\Actions\StatusSet\CreateStatus;
use App\Actions\StatusSet\CreateStatusSet;
use App\Actions\StatusSet\Data\ReorderStatusesData;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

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

    /** Render the status sets index page. */
    public function index(Request $request): Response
    {
        Gate::authorize('manage-status-sets');

        return Inertia::render('status-sets/index', [
            'statusSets' => $this->listStatusSets->handle($request->user(), withContainers: true),
        ]);
    }

    /** Create a new status set. */
    public function store(UpsertStatusSetData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->createStatusSet->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Update a status set. */
    public function update(UpsertStatusSetData $data, StatusSet $statusSet): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->updateStatusSet->handle($statusSet, $data);

        return redirect()->back();
    }

    /** Delete a status set. */
    public function destroy(StatusSet $statusSet): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->deleteStatusSet->handle($statusSet);

        return redirect()->back();
    }

    /** Add a status to a set. */
    public function storeStatus(UpsertStatusData $data, StatusSet $statusSet): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->createStatus->handle($statusSet, $data);

        return redirect()->back();
    }

    /** Update a status. */
    public function updateStatus(UpsertStatusData $data, Status $status): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->updateStatus->handle($status, $data);

        return redirect()->back();
    }

    /** Reorder statuses and move them between Open, Active, and Done. */
    public function reorderStatuses(ReorderStatusesData $data, StatusSet $statusSet): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->reorderStatuses->handle($statusSet, $data);

        return redirect()->back();
    }

    /** Delete a status. */
    public function destroyStatus(Status $status): RedirectResponse
    {
        Gate::authorize('manage-status-sets');

        $this->deleteStatus->handle($status);

        return redirect()->back();
    }
}
