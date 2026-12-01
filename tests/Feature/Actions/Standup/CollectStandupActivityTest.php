<?php

use App\Actions\Standup\Helpers\CollectStandupActivity;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;

describe('CollectStandupActivity helper', function (): void {
    it('keeps the newest events, oldest first, when there are more than the cap', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $total = CollectStandupActivity::MAX_EVENTS + 1;

        foreach (range(1, $total) as $minute) {
            TaskActivityLog::factory()->statusChanged()->create([
                'task_id' => $task->id,
                'user_id' => $fixture['user']->id,
                'to_status_name' => "Step {$minute}",
                'created_at' => now()->subMinutes($total + 1 - $minute),
            ]);
        }

        $activity = app(CollectStandupActivity::class)->handle($fixture['user'], now()->subDay());

        expect($activity['event_count'])->toBe(CollectStandupActivity::MAX_EVENTS);
        expect($activity['events'][0]['to_status'])->toBe('Step 2');
        expect(end($activity['events'])['to_status'])->toBe("Step {$total}");
    });

    it('keeps the newest comments, oldest first, when there are more than the cap', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $total = CollectStandupActivity::MAX_COMMENTS + 1;

        foreach (range(1, $total) as $minute) {
            TaskComment::factory()->create([
                'task_id' => $task->id,
                'user_id' => $fixture['user']->id,
                'body' => "Comment {$minute}",
                'created_at' => now()->subMinutes($total + 1 - $minute),
            ]);
        }

        $activity = app(CollectStandupActivity::class)->handle($fixture['user'], now()->subDay());

        expect($activity['comment_count'])->toBe(CollectStandupActivity::MAX_COMMENTS);
        expect($activity['comments'][0]['body'])->toBe('Comment 2');
        expect(end($activity['comments'])['body'])->toBe("Comment {$total}");
    });
});
