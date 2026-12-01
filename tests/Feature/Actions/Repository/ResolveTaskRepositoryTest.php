<?php

use App\Actions\Repository\Helpers\ResolveTaskRepository;
use App\Models\AiRepository;
use App\Models\Container;
use App\Models\ContainerRepository;
use App\Models\SprintSeries;
use App\Models\Stack;
use App\Models\Status;
use App\Models\Task;

/**
 * A repository of the container's stack, linked to the container.
 */
function linkRepositoryTo(Container $container): AiRepository
{
    $repository = AiRepository::factory()->create(['stack_id' => $container->stack_id]);
    ContainerRepository::factory()->create(['container_id' => $container->id, 'repository_id' => $repository->id]);

    return $repository;
}

/**
 * A sprint series with a backlog and two sprints, created in that order unless the backlog comes last.
 *
 * @return array{stack: Stack, open: Status, backlog: Container, sprint: Container, otherSprint: Container}
 */
function repositorySeriesFixture(bool $backlogLast = false): array
{
    $fixture = sprintSeriesFixture();
    $series = SprintSeries::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
    $inSeries = ['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id, 'sprint_series_id' => $series->id];
    $makeBacklog = fn (): Container => Container::factory()->create([...$inSeries, 'sprint_series_role' => 'backlog']);

    $backlog = $backlogLast ? null : $makeBacklog();
    $sprint = Container::factory()->sprint()->create($inSeries);
    $otherSprint = Container::factory()->sprint()->create($inSeries);
    $backlog ??= $makeBacklog();

    return ['stack' => $fixture['stack'], 'open' => $fixture['open'], 'backlog' => $backlog, 'sprint' => $sprint, 'otherSprint' => $otherSprint];
}

function resolveRepositoryFor(Container $container, Status $status): ?AiRepository
{
    $task = Task::factory()->for($container)->for($status, 'status')->create();

    return app(ResolveTaskRepository::class)->handle($task);
}

describe('ResolveTaskRepository', function (): void {
    it('uses the repository linked to the task\'s container', function (): void {
        $fixture = taskFixture();
        $repository = linkRepositoryTo($fixture['container']);

        expect(resolveRepositoryFor($fixture['container'], $fixture['open'])?->id)->toBe($repository->id);
    });

    it('finds nothing when the container has no link, even if another container does', function (): void {
        $fixture = taskFixture();
        linkRepositoryTo(Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]));

        expect(resolveRepositoryFor($fixture['container'], $fixture['open']))->toBeNull();
    });

    it('prefers the sprint\'s own link over the rest of its series', function (): void {
        $fixture = repositorySeriesFixture();
        linkRepositoryTo($fixture['backlog']);
        linkRepositoryTo($fixture['otherSprint']);
        $own = linkRepositoryTo($fixture['sprint']);

        expect(resolveRepositoryFor($fixture['sprint'], $fixture['open'])?->id)->toBe($own->id);
    });

    it('falls back to the backlog\'s link before an older sprint\'s', function (): void {
        $fixture = repositorySeriesFixture(backlogLast: true);
        linkRepositoryTo($fixture['sprint']);
        $backlogRepository = linkRepositoryTo($fixture['backlog']);

        expect(resolveRepositoryFor($fixture['otherSprint'], $fixture['open'])?->id)->toBe($backlogRepository->id);
    });

    it('falls back to the oldest linked container of the series without a backlog link', function (): void {
        $fixture = repositorySeriesFixture();
        $newestSprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['sprint']->status_set_id,
            'sprint_series_id' => $fixture['sprint']->sprint_series_id,
        ]);
        linkRepositoryTo($newestSprint);
        $oldest = linkRepositoryTo($fixture['otherSprint']);

        expect(resolveRepositoryFor($fixture['sprint'], $fixture['open'])?->id)->toBe($oldest->id);
    });

    it('skips a deleted container of the series', function (): void {
        $fixture = repositorySeriesFixture();
        linkRepositoryTo($fixture['backlog']);
        $fixture['backlog']->delete();
        $remaining = linkRepositoryTo($fixture['otherSprint']);

        expect(resolveRepositoryFor($fixture['sprint'], $fixture['open'])?->id)->toBe($remaining->id);
    });

    it('finds nothing when the task\'s container is deleted', function (): void {
        $fixture = taskFixture();
        linkRepositoryTo($fixture['container']);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $fixture['container']->delete();

        expect(app(ResolveTaskRepository::class)->handle($task))->toBeNull();
    });

    it('ignores a linked repository from another stack', function (): void {
        $fixture = taskFixture();
        $foreign = AiRepository::factory()->create();
        ContainerRepository::factory()->create(['container_id' => $fixture['container']->id, 'repository_id' => $foreign->id]);

        expect(resolveRepositoryFor($fixture['container'], $fixture['open']))->toBeNull();
    });
});
