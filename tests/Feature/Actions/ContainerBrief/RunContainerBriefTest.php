<?php

use App\Actions\AiSettings\Helpers\PromptWithStackAi;
use App\Actions\ContainerBrief\GetContainerBrief;
use App\Actions\ContainerBrief\Helpers\CollectContainerBriefSnapshot;
use App\Actions\ContainerBrief\RunContainerBrief;
use App\Actions\Realtime\BroadcastStackChange;
use App\Ai\Agents\ContainerBriefAgent;
use App\Enums\ContainerBriefStatus;
use App\Jobs\GenerateContainerBriefJob;
use App\Models\Container;
use App\Models\ContainerBrief;
use App\Models\StackAiSetting;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentMention;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

describe('RunContainerBrief action', function (): void {
    it('completes immediately when the container has no tasks', function (): void {
        Bus::fake();
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(RunContainerBrief::class)->handle($fixture['user'], $fixture['container']);

        expect($result->status)->toBe(ContainerBriefStatus::Completed);
        expect($result->focus)->toBe('This container has no tasks yet.');
        Bus::assertNotDispatched(GenerateContainerBriefJob::class);
    });

    it('queues a brief when the container has tasks', function (): void {
        Bus::fake();
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Login bug',
        ]);

        $result = app(RunContainerBrief::class)->handle($fixture['user'], $fixture['container']);

        expect($result->status)->toBe(ContainerBriefStatus::Queued);
        Bus::assertDispatched(GenerateContainerBriefJob::class);
    });
});

describe('GenerateContainerBriefJob', function (): void {
    it('writes the status sections from the brief agent', function (): void {
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Login bug',
        ]);
        $brief = ContainerBrief::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $fixture['container']->id,
            'user_id' => $fixture['user']->id,
        ]);

        ContainerBriefAgent::fake([
            [
                'focus' => 'The container is about the login bug.',
                'finished' => [],
                'unfinished' => [
                    ['title' => 'Login bug', 'detail' => 'Still open.'],
                ],
                'in_progress' => [],
                'needs_action' => [],
            ],
        ]);

        $job = new GenerateContainerBriefJob($brief->id, $fixture['container']->id);
        $job->handle(
            app(CollectContainerBriefSnapshot::class),
            app(PromptWithStackAi::class),
            app(BroadcastStackChange::class),
        );

        $brief->refresh();
        expect($brief->status)->toBe(ContainerBriefStatus::Completed);
        expect($brief->summary['focus'])->toBe('The container is about the login bug.');
        expect($brief->summary['unfinished'][0]['title'])->toBe('Login bug');
    });
});

describe('CollectContainerBriefSnapshot', function (): void {
    it('does not flag a todo task that has sat untouched', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Still todo',
        ]);
        Task::query()->whereKey($task->id)->update(['updated_at' => now()->subDays(10)]);

        $row = briefTask($fixture['container'], 'Still todo');

        expect($row['waiting_on'])->toBeNull();
    });

    it('flags a mention that has had no reply for two days', function (): void {
        $fixture = taskFixture();
        $asked = User::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'name' => 'Ada Lovelace',
        ]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Needs the export',
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Ada, can you send the export?',
            'created_at' => now()->subDays(3),
        ]);
        TaskCommentMention::factory()->create([
            'task_comment_id' => $comment->id,
            'mentioned_user_id' => $asked->id,
        ]);

        $row = briefTask($fixture['container'], $task->title);

        expect($row['waiting_on'])->toBe(['Ada Lovelace']);
        expect($row['waiting_days'])->toBeGreaterThanOrEqual(CollectContainerBriefSnapshot::ASK_QUIET_DAYS);
        expect($row['ask_comment'])->toBe('Ada, can you send the export?');
    });

    it('does not flag a mention that is newer than two days', function (): void {
        $fixture = taskFixture();
        $asked = User::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'name' => 'Ada Lovelace',
        ]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Fresh ask',
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Ada, can you send the export?',
            'created_at' => now()->subDay(),
        ]);
        TaskCommentMention::factory()->create([
            'task_comment_id' => $comment->id,
            'mentioned_user_id' => $asked->id,
        ]);

        $row = briefTask($fixture['container'], 'Fresh ask');

        expect($row['waiting_on'])->toBeNull();
    });

    it('does not flag a mention after that person replies', function (): void {
        $fixture = taskFixture();
        $asked = User::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'name' => 'Ada Lovelace',
        ]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Answered ask',
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Ada, can you send the export?',
            'created_at' => now()->subDays(4),
        ]);
        TaskCommentMention::factory()->create([
            'task_comment_id' => $comment->id,
            'mentioned_user_id' => $asked->id,
        ]);
        TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $asked->id,
            'body' => 'Sent it.',
            'created_at' => now()->subDays(3),
        ]);

        $row = briefTask($fixture['container'], 'Answered ask');

        expect($row['waiting_on'])->toBeNull();
    });
});

describe('GetContainerBrief action', function (): void {
    it('marks a brief that never left the queue as failed', function (): void {
        $fixture = taskFixture();
        ContainerBrief::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $fixture['container']->id,
            'user_id' => $fixture['user']->id,
            'created_at' => now()->subSeconds(GetContainerBrief::QUEUED_GRACE_SECONDS + 5),
        ]);

        $result = app(GetContainerBrief::class)->handle($fixture['user'], $fixture['container']);

        expect($result->pending)->toBeNull();
        expect($result->latest?->status)->toBe(ContainerBriefStatus::Failed);
        expect($result->latest?->error_message)->toBe('Status brief never started. No queue worker is processing AI jobs.');
        expect($result->history)->toHaveCount(1);
    });

    it('returns who requested the brief and earlier briefs', function (): void {
        $fixture = taskFixture();
        $fixture['user']->update(['name' => 'Ada Lovelace']);

        $older = ContainerBrief::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $fixture['container']->id,
            'user_id' => $fixture['user']->id,
            'ran_at' => now()->subDay(),
            'summary' => [
                'focus' => 'Older focus.',
                'finished' => [],
                'unfinished' => [],
                'in_progress' => [],
                'needs_action' => [],
            ],
        ]);
        $newer = ContainerBrief::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $fixture['container']->id,
            'user_id' => $fixture['user']->id,
            'summary' => [
                'focus' => 'Newer focus.',
                'finished' => [],
                'unfinished' => [],
                'in_progress' => [],
                'needs_action' => [],
            ],
        ]);
        ContainerBrief::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $fixture['container']->id,
            'user_id' => $fixture['user']->id,
        ]);

        $result = app(GetContainerBrief::class)->handle($fixture['user'], $fixture['container']);

        expect($result->latest?->public_id)->toBe($newer->public_id);
        expect($result->latest?->requested_by_name)->toBe('Ada Lovelace');
        expect($result->latest?->created_at)->not->toBe('');
        expect($result->history)->toHaveCount(2);
        expect($result->history[0]->public_id)->toBe($newer->public_id);
        expect($result->history[1]->public_id)->toBe($older->public_id);
        expect($result->history[1]->focus)->toBe('Older focus.');
        expect($result->pending?->status)->toBe(ContainerBriefStatus::Queued);
    });
});

/**
 * @return array<string, mixed>
 */
function briefTask(Container $container, string $title): array
{
    $row = collect(app(CollectContainerBriefSnapshot::class)->handle($container)['tasks'])
        ->firstWhere('title', $title);

    expect($row)->not->toBeNull();

    return $row;
}
