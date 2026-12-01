<?php

use App\Actions\Team\DeleteTeam;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\Team;

describe('DeleteTeam action', function (): void {
    it('deletes the team', function (): void {
        $team = Team::factory()->create();
        $teamId = $team->id;

        app(DeleteTeam::class)->handle($team);

        expect(Team::find($teamId))->toBeNull();
    });

    it('nulls team_id on tasks that referenced the deleted team', function (): void {
        $team = Team::factory()->create();
        $statusSet = StatusSet::factory()->create();
        $openStatus = Status::factory()->for($statusSet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($statusSet)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($statusSet)->create();
        $task = Task::factory()->for($container)->for($openStatus, 'status')->create([
            'team_id' => $team->id,
        ]);

        app(DeleteTeam::class)->handle($team);

        expect($task->fresh()->team_id)->toBeNull();
    });
});
