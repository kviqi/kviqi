<?php

use App\Actions\Container\CreateContainerSavedView;
use App\Actions\Container\Data\SaveContainerViewData;
use App\Actions\Container\DeleteContainerSavedView;
use App\Events\StackWorkspaceChanged;
use App\Models\ContainerSavedView;
use Illuminate\Support\Facades\Event;

describe('DeleteContainerSavedView action', function (): void {
    it('removes the view', function (): void {
        $fixture = stackFixture();
        $created = app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Temporary',
                'layout' => 'list',
                'filters' => [],
            ]),
        );
        $view = $fixture['container']->savedViews()->where('public_id', $created->public_id)->firstOrFail();

        app(DeleteContainerSavedView::class)->handle($fixture['container'], $view);

        expect(ContainerSavedView::query()->where('public_id', $created->public_id)->exists())->toBeFalse();
    });

    it('broadcasts a container change on the stack channel', function (): void {
        $fixture = stackFixture();
        $created = app(CreateContainerSavedView::class)->handle(
            $fixture['admin'],
            $fixture['container'],
            SaveContainerViewData::from([
                'name' => 'Temporary',
                'layout' => 'list',
                'filters' => [],
            ]),
        );
        $view = $fixture['container']->savedViews()->where('public_id', $created->public_id)->firstOrFail();

        Event::fake([StackWorkspaceChanged::class]);

        app(DeleteContainerSavedView::class)->handle($fixture['container'], $view);

        Event::assertDispatched(StackWorkspaceChanged::class, function (StackWorkspaceChanged $event) use ($fixture): bool {
            return $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'container'
                && $event->publicId === $fixture['container']->public_id;
        });
    });
});
