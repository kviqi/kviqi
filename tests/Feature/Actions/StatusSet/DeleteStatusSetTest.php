<?php

use App\Actions\StatusSet\DeleteStatusSet;
use App\Models\Container;
use App\Models\StatusSet;
use Illuminate\Validation\ValidationException;

describe('DeleteStatusSet action', function (): void {
    it('deletes a status set that is not referenced by any container', function (): void {
        $set = StatusSet::factory()->create();
        $setId = $set->id;

        app(DeleteStatusSet::class)->handle($set);

        expect(StatusSet::find($setId))->toBeNull();
    });

    it('throws ValidationException when a container references the set', function (): void {
        $set = StatusSet::factory()->create();
        Container::factory()->for($set)->create();

        expect(fn () => app(DeleteStatusSet::class)->handle($set))
            ->toThrow(ValidationException::class);
    });

    it('throws ValidationException even when the container is soft-deleted', function (): void {
        $set = StatusSet::factory()->create();
        $container = Container::factory()->for($set)->create();
        $container->delete(); // soft-delete

        expect(fn () => app(DeleteStatusSet::class)->handle($set->fresh()))
            ->toThrow(ValidationException::class);
    });
});
