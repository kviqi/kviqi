<?php

use App\Actions\AiSettings\Helpers\ApplyStackAiCredentials;
use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Standup\Helpers\CollectStandupActivity;
use App\Actions\Standup\RunStandup;
use App\Ai\Agents\StandupDigestAgent;
use App\Enums\StandupNoteStatus;
use App\Enums\TaskActivityEvent;
use App\Jobs\GenerateStandupNoteJob;
use App\Models\StackAiSetting;
use App\Models\StandupNote;
use App\Models\Task;
use App\Models\TaskActivityLog;
use Illuminate\Support\Facades\Bus;

describe('RunStandup action', function (): void {
    it('completes immediately when there is no activity since the last window', function (): void {
        Bus::fake();
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(RunStandup::class)->handle($fixture['user']);

        expect($result->status)->toBe(StandupNoteStatus::Completed);
        expect($result->pointers[0]->title)->toBe('No recent activity');
        Bus::assertNotDispatched(GenerateStandupNoteJob::class);
    });

    it('dispatches a job when the user has activity since the last standup', function (): void {
        Bus::fake();
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $task->assignees()->attach($fixture['user']->id);
        TaskActivityLog::factory()->statusChanged()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'from_status_name' => 'Open',
            'to_status_name' => 'In progress',
            'created_at' => now()->subHour(),
        ]);

        $result = app(RunStandup::class)->handle($fixture['user']);

        expect($result->status)->toBe(StandupNoteStatus::Queued);
        Bus::assertDispatched(GenerateStandupNoteJob::class);
    });

    it('rejects when standup AI is not enabled', function (): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(RunStandup::class)->handle($fixture['member']),
            'standup',
        );
    });

    it('rejects a second run while one is already queued', function (): void {
        $fixture = stackFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        StandupNote::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['member']->id,
        ]);

        expectValidationError(
            fn () => app(RunStandup::class)->handle($fixture['member']),
            'standup',
        );
    });

    it('ignores activity from before the last completed standup', function (): void {
        Bus::fake();
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $task->assignees()->attach($fixture['user']->id);
        TaskActivityLog::factory()->statusChanged()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'from_status_name' => 'Open',
            'to_status_name' => 'In progress',
            'created_at' => now(),
        ]);

        $this->travel(1)->hour();

        StandupNote::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['user']->id,
            'status' => StandupNoteStatus::Completed,
            'ran_at' => now()->subMinute(),
        ]);

        $result = app(RunStandup::class)->handle($fixture['user']);

        expect($result->status)->toBe(StandupNoteStatus::Completed);
        expect($result->pointers[0]->title)->toBe('No recent activity');
        Bus::assertNotDispatched(GenerateStandupNoteJob::class);
    });
});

describe('GenerateStandupNoteJob', function (): void {
    it('writes structured pointers from the standup agent', function (): void {
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Login bug',
        ]);
        $task->assignees()->attach($fixture['user']->id);
        TaskActivityLog::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'event' => TaskActivityEvent::StatusChanged,
            'from_status_name' => 'Open',
            'to_status_name' => 'Done',
            'created_at' => now()->subMinutes(10),
        ]);

        $note = StandupNote::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['user']->id,
            'period_start' => now()->subDay(),
        ]);

        StandupDigestAgent::fake([
            ['pointers' => [
                ['title' => 'Finished login bug', 'detail' => 'Moved from Open to Done.'],
            ]],
        ]);

        $job = new GenerateStandupNoteJob($note->id, $fixture['user']->id);
        $job->handle(
            app(CollectStandupActivity::class),
            app(ApplyStackAiCredentials::class),
            app(BroadcastUserChange::class),
        );

        $note->refresh();
        expect($note->status)->toBe(StandupNoteStatus::Completed);
        expect($note->pointers[0]['title'])->toBe('Finished login bug');
        StandupDigestAgent::assertPrompted(fn ($prompt) => str_contains((string) $prompt->prompt, 'Login bug'));
    });

    it('marks the note failed when the agent returns no pointers', function (): void {
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $task->assignees()->attach($fixture['user']->id);
        TaskActivityLog::factory()->statusChanged()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'created_at' => now()->subMinutes(10),
        ]);

        $note = StandupNote::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['user']->id,
            'period_start' => now()->subDay(),
        ]);

        StandupDigestAgent::fake([
            ['pointers' => []],
        ]);

        $job = new GenerateStandupNoteJob($note->id, $fixture['user']->id);
        $job->handle(
            app(CollectStandupActivity::class),
            app(ApplyStackAiCredentials::class),
            app(BroadcastUserChange::class),
        );

        $note->refresh();
        expect($note->status)->toBe(StandupNoteStatus::Failed);
        expect($note->error_message)->toBe('The standup agent returned no pointers.');
    });
});
