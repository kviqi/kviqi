<?php

use App\Actions\Task\Helpers\GenerateTaskPublicId;
use App\Models\Task;

describe('GenerateTaskPublicId helper', function (): void {
    it('generates a unique 10-character public id', function (): void {
        $publicId = app(GenerateTaskPublicId::class)->handle();

        expect($publicId)->toHaveLength(GenerateTaskPublicId::LENGTH);
        expect(Task::withTrashed()->where('public_id', $publicId)->exists())->toBeFalse();
    });

    it('does not reuse a public id from a soft-deleted task', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();
        $existingId = $task->public_id;
        $task->delete();

        $newId = app(GenerateTaskPublicId::class)->handle();

        expect($newId)->not->toBe($existingId);
        expect(Task::withTrashed()->where('public_id', $newId)->exists())->toBeFalse();
    });
});
