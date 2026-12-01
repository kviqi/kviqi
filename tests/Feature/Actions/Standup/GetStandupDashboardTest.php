<?php

use App\Actions\Standup\FailStuckStandupNotes;
use App\Actions\Standup\GetStandupDashboard;
use App\Enums\StandupNoteStatus;
use App\Models\StackAiSetting;
use App\Models\StandupNote;
use Illuminate\Support\Facades\DB;

describe('GetStandupDashboard action', function (): void {
    it('reports the feature as disabled when settings are missing', function (): void {
        $fixture = stackFixture();

        $result = app(GetStandupDashboard::class)->handle($fixture['member']);

        expect($result->enabled)->toBeFalse();
        expect($result->can_run)->toBeFalse();
        expect($result->can_manage_settings)->toBeFalse();
        expect($result->notes)->toHaveCount(0);
        expect($result->pending)->toBeNull();
    });

    it('returns recent completed notes and pending state', function (): void {
        $fixture = stackFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);

        StandupNote::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['member']->id,
            'status' => StandupNoteStatus::Completed,
            'ran_at' => now()->subHour(),
            'pointers' => [['title' => 'Shipped login', 'detail' => 'Moved to Done.']],
        ]);
        StandupNote::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['member']->id,
        ]);
        StandupNote::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['admin']->id,
            'pointers' => [['title' => 'Other user', 'detail' => 'Should be hidden.']],
        ]);

        $result = app(GetStandupDashboard::class)->handle($fixture['member']);

        expect($result->enabled)->toBeTrue();
        expect($result->can_run)->toBeTrue();
        expect($result->notes)->toHaveCount(1);
        expect($result->notes[0]->pointers[0]->title)->toBe('Shipped login');
        expect($result->pending?->status)->toBe(StandupNoteStatus::Queued);
        expect($result->last_ran_at)->not->toBeNull();
    });

    it('lets stack admins manage AI settings', function (): void {
        $fixture = stackFixture();

        $result = app(GetStandupDashboard::class)->handle($fixture['admin']);

        expect($result->can_manage_settings)->toBeTrue();
    });

    it('includes failed notes from the last week and hides older history', function (): void {
        $fixture = stackFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);

        StandupNote::factory()->failed()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['member']->id,
            'created_at' => now()->subDays(2),
        ]);
        StandupNote::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['member']->id,
            'created_at' => now()->subDays(10),
            'ran_at' => now()->subDays(10),
        ]);

        $result = app(GetStandupDashboard::class)->handle($fixture['member']);

        expect($result->notes)->toHaveCount(1);
        expect($result->notes[0]->status)->toBe(StandupNoteStatus::Failed);
    });

    it('marks a standup that never left the queue as failed', function (): void {
        $fixture = stackFixture();
        $note = StandupNote::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['member']->id,
            'created_at' => now()->subSeconds(FailStuckStandupNotes::QUEUED_GRACE_SECONDS + 5),
        ]);
        $jobId = DB::table('jobs')->insertGetId([
            'queue' => 'ai',
            'payload' => json_encode([
                'data' => [
                    'command' => 'O:34:"App\\Jobs\\GenerateStandupNoteJob":2:{s:13:"standupNoteId";i:'.$note->id.';}',
                ],
            ], JSON_THROW_ON_ERROR),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->getTimestamp(),
            'created_at' => now()->getTimestamp(),
        ]);

        $result = app(GetStandupDashboard::class)->handle($fixture['member']);

        $note->refresh();
        expect($note->status)->toBe(StandupNoteStatus::Failed);
        expect($note->error_message)->toBe('Standup never started. No queue worker is processing AI jobs.');
        expect($result->pending)->toBeNull();
        expect($result->notes)->toHaveCount(1);
        expect($result->notes[0]->status)->toBe(StandupNoteStatus::Failed);
        expect(DB::table('jobs')->where('id', $jobId)->exists())->toBeFalse();
    });
});
