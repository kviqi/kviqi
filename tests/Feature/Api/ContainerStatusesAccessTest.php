<?php

use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * A stack member, a container they are invited to whose statuses were created out of board
 * order, and an invited-only container they are not on.
 *
 * @return array{member: User, visible: Container, hidden: Container, keysInOrder: list<string>}
 */
function containerStatusesFixture(): array
{
    $stack = Stack::factory()->create();
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $done = Status::factory()->for($set)->done()->create(['sort_order' => 2]);
    $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
    $active = Status::factory()->for($set)->active()->create(['sort_order' => 1]);
    $visible = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
    $visible->users()->attach($member);
    $hidden = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);

    return [
        'member' => $member,
        'visible' => $visible,
        'hidden' => $hidden,
        'keysInOrder' => [$open->key, $active->key, $done->key],
    ];
}

describe('container statuses endpoint', function (): void {
    it('returns the status set in board order over the API', function (): void {
        $fixture = containerStatusesFixture();
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->getJson(route('api.containers.statuses.index', $fixture['visible']))
            ->assertOk()
            ->assertJsonPath('*.key', $fixture['keysInOrder']);
    });

    it('returns the status set in board order on the web', function (): void {
        $fixture = containerStatusesFixture();
        $this->actingAs($fixture['member']);

        $this->getJson(route('containers.statuses.index', $fixture['visible']))
            ->assertOk()
            ->assertJsonPath('*.key', $fixture['keysInOrder']);
    });

    it('hides a container the member cannot see', function (): void {
        $fixture = containerStatusesFixture();

        Sanctum::actingAs($fixture['member'], ['*']);
        $this->getJson(route('api.containers.statuses.index', $fixture['hidden']))->assertNotFound();

        $this->actingAs($fixture['member'], 'web');
        $this->getJson(route('containers.statuses.index', $fixture['hidden']))->assertNotFound();
    });
});
