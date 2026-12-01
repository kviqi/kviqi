<?php

use App\Actions\Shared\Helpers\ParseTimeEstimateInput;

describe('ParseTimeEstimateInput', function (): void {
    it('parses plain numbers as hours', function (): void {
        $result = app(ParseTimeEstimateInput::class)->handle('32');

        expect($result)->toBe(['success' => true, 'minutes' => 32 * 60]);
    });

    it('parses day units using eight-hour work days', function (): void {
        $result = app(ParseTimeEstimateInput::class)->handle('4 days');

        expect($result)->toBe(['success' => true, 'minutes' => 32 * 60]);
    });

    it('parses week units using forty-hour work weeks', function (): void {
        $result = app(ParseTimeEstimateInput::class)->handle('1 week');

        expect($result)->toBe(['success' => true, 'minutes' => 40 * 60]);
    });

    it('parses combined day and hour units', function (): void {
        $result = app(ParseTimeEstimateInput::class)->handle('2 days 4 hours');

        expect($result)->toBe(['success' => true, 'minutes' => 20 * 60]);
    });

    it('returns null for empty input', function (): void {
        $result = app(ParseTimeEstimateInput::class)->handle('');

        expect($result)->toBe(['success' => true, 'minutes' => null]);
    });

    it('rejects unsupported formats', function (): void {
        $result = app(ParseTimeEstimateInput::class)->handle('soon');

        expect($result['success'])->toBeFalse();
    });
});
