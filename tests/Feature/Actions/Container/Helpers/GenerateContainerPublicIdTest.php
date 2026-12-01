<?php

use App\Actions\Container\Helpers\GenerateContainerPublicId;
use App\Models\Container;

describe('GenerateContainerPublicId helper', function (): void {
    it('generates an 8-character id using the allowed mixed-case charset', function (): void {
        $charset = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $pattern = '/^['.preg_quote($charset, '/').']{8}$/';

        $publicId = app(GenerateContainerPublicId::class)->handle();

        expect($publicId)->toHaveLength(8);
        expect($publicId)->toMatch($pattern);
    });

    it('uses at most two uppercase letters', function (): void {
        $generator = app(GenerateContainerPublicId::class);

        foreach (range(1, 50) as $_) {
            $uppercaseCount = preg_match_all('/[A-Z]/', $generator->handle());

            expect($uppercaseCount)->toBeLessThanOrEqual(2);
        }
    });

    it('generates unique ids across multiple calls', function (): void {
        $generator = app(GenerateContainerPublicId::class);
        $ids = collect(range(1, 20))->map(fn () => $generator->handle());

        expect($ids->unique())->toHaveCount(20);
    });

    it('does not reuse a public id from a soft-deleted container', function (): void {
        $fixture = stackFixture();
        $existingId = $fixture['container']->public_id;
        $fixture['container']->delete();

        $newId = app(GenerateContainerPublicId::class)->handle();

        expect($newId)->not->toBe($existingId);
        expect(Container::withTrashed()->where('public_id', $newId)->exists())->toBeFalse();
    });
});
