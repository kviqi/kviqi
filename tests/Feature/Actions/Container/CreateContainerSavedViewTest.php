<?php

use App\Actions\Container\CreateContainerSavedView;
use App\Actions\Container\Data\SaveContainerViewData;
use App\Enums\ContainerView;
use App\Events\StackWorkspaceChanged;
use App\Models\ContainerSavedView;
use App\Models\Stack;
use App\Models\Team;
use Illuminate\Support\Facades\Event;

describe('CreateContainerSavedView action', function (): void {
    it('creates a shared view and returns its data', function (): void {
        $fixture = stackFixture();

        $result = app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Bugs only',
                'layout' => 'board',
                'filters' => ['types' => ['bug']],
            ]),
        );

        expect($result->name)->toBe('Bugs only');
        expect($result->layout)->toBe(ContainerView::Board);
        expect($result->filters->types)->toBe(['bug']);
        expect(ContainerSavedView::query()->where('public_id', $result->public_id)->exists())->toBeTrue();
    });

    it('requires a name', function (): void {
        expectValidationError(
            fn () => SaveContainerViewData::validate([
                'layout' => 'list',
                'filters' => [],
            ]),
            'name',
        );
    });

    it('rejects an unknown task type', function (): void {
        expectValidationError(
            fn () => SaveContainerViewData::validate([
                'name' => 'Broken',
                'layout' => 'list',
                'filters' => ['types' => ['grid']],
            ]),
            'filters.types.0',
        );
    });

    it('rejects a team from another stack', function (): void {
        $fixture = stackFixture();
        $otherStack = Stack::factory()->create();
        $team = Team::factory()->create(['stack_id' => $otherStack->id]);

        expectValidationError(
            fn () => app(CreateContainerSavedView::class)->handle(
                $fixture['admin'],
                $fixture['container'],
                SaveContainerViewData::from([
                    'name' => 'Other stack',
                    'layout' => 'list',
                    'filters' => ['team_keys' => [$team->key]],
                ]),
            ),
            'filters.team_keys',
        );
    });

    it('broadcasts a container change on the stack channel', function (): void {
        $fixture = stackFixture();

        Event::fake([StackWorkspaceChanged::class]);

        app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Shared',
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
