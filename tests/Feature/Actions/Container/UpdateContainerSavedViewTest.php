<?php

use App\Actions\Container\CreateContainerSavedView;
use App\Actions\Container\Data\SaveContainerViewData;
use App\Actions\Container\UpdateContainerSavedView;
use App\Enums\ContainerView;
use App\Events\StackWorkspaceChanged;
use App\Models\Stack;
use App\Models\Team;
use Illuminate\Support\Facades\Event;

describe('UpdateContainerSavedView action', function (): void {
    it('renames a view and replaces its filters', function (): void {
        $fixture = stackFixture();
        $created = app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Before',
                'layout' => 'list',
                'filters' => ['types' => ['bug']],
            ]),
        );
        $view = $fixture['container']->savedViews()->where('public_id', $created->public_id)->firstOrFail();

        $result = app(UpdateContainerSavedView::class)->handle(
            $fixture['container'],
            $view,
            SaveContainerViewData::from([
                'name' => 'After',
                'layout' => 'board',
                'filters' => ['priorities' => ['urgent']],
            ]),
        );

        expect($result->name)->toBe('After');
        expect($result->layout)->toBe(ContainerView::Board);
        expect($result->filters->priorities)->toBe(['urgent']);
        expect($result->filters->types)->toBe([]);
    });

    it('rejects a team from another stack', function (): void {
        $fixture = stackFixture();
        $created = app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Mine',
                'layout' => 'list',
                'filters' => [],
            ]),
        );
        $view = $fixture['container']->savedViews()->where('public_id', $created->public_id)->firstOrFail();
        $team = Team::factory()->create(['stack_id' => Stack::factory()->create()->id]);

        expectValidationError(
            fn () => app(UpdateContainerSavedView::class)->handle(
                $fixture['container'],
                $view,
                SaveContainerViewData::from([
                    'name' => 'Mine',
                    'layout' => 'list',
                    'filters' => ['team_keys' => [$team->key]],
                ]),
            ),
            'filters.team_keys',
        );
    });

    it('broadcasts a container change on the stack channel', function (): void {
        $fixture = stackFixture();
        $created = app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Shared',
                'layout' => 'list',
                'filters' => [],
            ]),
        );
        $view = $fixture['container']->savedViews()->where('public_id', $created->public_id)->firstOrFail();

        Event::fake([StackWorkspaceChanged::class]);

        app(UpdateContainerSavedView::class)->handle(
            $fixture['container'],
            $view,
            SaveContainerViewData::from([
                'name' => 'Renamed',
                'layout' => 'list',
                'filters' => [],
            ]),
        );

        Event::assertDispatched(StackWorkspaceChanged::class, function (StackWorkspaceChanged $event) use ($fixture): bool {
            return $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'container'
                && $event->publicId === $fixture['container']->public_id;
        });
    });
});
