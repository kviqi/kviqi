<?php

namespace App\Http\Controllers\Web;

use App\Actions\Team\CreateTeam;
use App\Actions\Team\Data\UpsertTeamData;
use App\Actions\Team\DeleteTeam;
use App\Actions\Team\UpdateTeam;
use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    public function __construct(
        private readonly CreateTeam $createTeam,
        private readonly UpdateTeam $updateTeam,
        private readonly DeleteTeam $deleteTeam,
    ) {}

    /** Create a new team. */
    public function store(UpsertTeamData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-teams');

        $this->createTeam->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Update an existing team. */
    public function update(UpsertTeamData $data, Team $team): RedirectResponse
    {
        Gate::authorize('manage-teams');

        $this->updateTeam->handle($team, $data);

        return redirect()->back();
    }

    /** Delete a team. */
    public function destroy(Team $team): RedirectResponse
    {
        Gate::authorize('manage-teams');

        $this->deleteTeam->handle($team);

        return redirect()->back();
    }
}
