<?php

use App\Actions\Shared\Helpers\GeneratePublicId;

describe('GeneratePublicId helper', function (): void {
    it('generates candidates with the expected length and charset', function (int $length): void {
        $charset = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $pattern = '/^['.preg_quote($charset, '/').']{'.$length.'}$/';
        $publicId = app(GeneratePublicId::class)->candidate($length);

        expect($publicId)->toHaveLength($length);
        expect($publicId)->toMatch($pattern);
    })->with([6, 8, 10]);

    it('uses at most two uppercase letters', function (): void {
        $generator = app(GeneratePublicId::class);

        foreach (range(1, 50) as $_) {
            $uppercaseCount = preg_match_all('/[A-Z]/', $generator->candidate(10));

            expect($uppercaseCount)->toBeLessThanOrEqual(2);
        }
    });
});
