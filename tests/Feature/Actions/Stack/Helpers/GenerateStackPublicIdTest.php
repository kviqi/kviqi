<?php

use App\Actions\Stack\Helpers\GenerateStackPublicId;
use App\Models\Stack;

describe('GenerateStackPublicId helper', function (): void {
    it('generates a unique 6-character public id', function (): void {
        $publicId = app(GenerateStackPublicId::class)->handle();

        expect($publicId)->toHaveLength(GenerateStackPublicId::LENGTH);
        expect(Stack::where('public_id', $publicId)->exists())->toBeFalse();
    });

    it('generates unique ids across multiple calls', function (): void {
        $generator = app(GenerateStackPublicId::class);
        $ids = collect(range(1, 20))->map(fn () => $generator->handle());

        expect($ids->unique())->toHaveCount(20);
    });
});
