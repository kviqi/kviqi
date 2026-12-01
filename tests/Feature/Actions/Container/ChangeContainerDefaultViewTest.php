<?php

use App\Actions\Container\ChangeContainerDefaultView;
use App\Actions\Container\Data\ChangeContainerDefaultViewData;
use App\Enums\ContainerView;
use App\Events\StackWorkspaceChanged;
use App\Models\Container;
use Illuminate\Support\Facades\Event;

describe('ChangeContainerDefaultView action', function (): void {
    it('starts every container on the list view', function (): void {
        $fixture = stackFixture();

        expect($fixture['container']->fresh()->default_view)->toBe(ContainerView::List);
    });

    it('sets the default view and returns it on the container data', function (): void {
        $fixture = stackFixture();

        $result = app(ChangeContainerDefaultView::class)->handle(
            $fixture['container'],
            ChangeContainerDefaultViewData::from(['default_view' => 'board']),
        );

        expect($result->default_view)->toBe(ContainerView::Board);
        expect(Container::find($fixture['container']->id)->default_view)->toBe(ContainerView::Board);
    });

    it('can switch back to the list view', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['default_view' => ContainerView::Board]);

        $result = app(ChangeContainerDefaultView::class)->handle(
            $fixture['container'],
            ChangeContainerDefaultViewData::from(['default_view' => 'list']),
        );

        expect($result->default_view)->toBe(ContainerView::List);
    });

    it('rejects an unknown view', function (): void {
        expectValidationError(
            fn () => ChangeContainerDefaultViewData::validate(['default_view' => 'grid']),
            'default_view',
        );
    });

    it('requires a view', function (): void {
        expectValidationError(
            fn () => ChangeContainerDefaultViewData::validate([]),
            'default_view',
        );
    });

    it('broadcasts a container change on the stack channel', function (): void {
        $fixture = stackFixture();

        Event::fake([StackWorkspaceChanged::class]);

        app(ChangeContainerDefaultView::class)->handle(
            $fixture['container'],
            ChangeContainerDefaultViewData::from(['default_view' => 'board']),
        );

        Event::assertDispatched(StackWorkspaceChanged::class, function (StackWorkspaceChanged $event) use ($fixture): bool {
            return $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'container'
                && $event->publicId === $fixture['container']->public_id;
        });
    });
});
