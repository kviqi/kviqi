<?php

namespace App\Http\Controllers\Api;

use App\Actions\Team\CreateTeam;
use App\Actions\Team\Data\TeamData;
use App\Actions\Team\Data\UpsertTeamData;
use App\Actions\Team\DeleteTeam;
use App\Actions\Team\ListTeams;
use App\Actions\Team\UpdateTeam;
use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    public function __construct(
        private readonly ListTeams $listTeams,
        private readonly CreateTeam $createTeam,
        private readonly UpdateTeam $updateTeam,
        private readonly DeleteTeam $deleteTeam,
    ) {}

    /**
     * Return all teams.
     *
     * @return Collection<int, TeamData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('manage-teams');

        return $this->listTeams->handle($request->user());
    }

    /** Create a new team. */
    public function store(UpsertTeamData $data, Request $request): TeamData
    {
        Gate::authorize('manage-teams');

        return $this->createTeam->handle($request->user(), $data);
    }

    /** Update an existing team. */
    public function update(UpsertTeamData $data, Team $team): TeamData
    {
        Gate::authorize('manage-teams');

        return $this->updateTeam->handle($team, $data);
    }

    /** Delete a team. */
    public function destroy(Team $team): Response
    {
        Gate::authorize('manage-teams');

        $this->deleteTeam->handle($team);

        return response()->noContent();
    }
}
