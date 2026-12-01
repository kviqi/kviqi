<?php

use App\Actions\AiSettings\Data\UpdateAiSettingsData;
use App\Actions\AiSettings\Helpers\ApplyStackAiCredentials;
use App\Actions\AiSettings\UpdateAiSettings;
use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Standup\Helpers\CollectStandupActivity;
use App\Actions\Task\CreateTask;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\Todo\CreateTodo;
use App\Actions\Todo\Data\CreateTodoData;
use App\Enums\AiProvider;
use App\Enums\StandupNoteStatus;
use App\Events\StackWorkspaceChanged;
use App\Events\UserWorkspaceChanged;
use App\Jobs\GenerateStandupNoteJob;
use App\Models\StackAiSetting;
use App\Models\StandupNote;
use App\Models\Task;
use Illuminate\Support\Facades\Event;

describe('workspace realtime broadcasts', function (): void {
    it('dispatches StackWorkspaceChanged on the stack channel when a task is created', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        Event::fake([StackWorkspaceChanged::class, UserWorkspaceChanged::class]);

        $result = app(CreateTask::class)->handle($fixture['user'], createTaskData($fixture['container'], [
            'title' => 'Realtime task '.uniqid(),
        ]));

        Event::assertDispatched(StackWorkspaceChanged::class, function (StackWorkspaceChanged $event) use ($fixture, $result): bool {
            return $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'task'
                && $event->publicId === $result->public_id
                && $event->broadcastAs() === 'WorkspaceChanged'
                && $event->broadcastOn()[0]->name === 'private-stacks.'.$fixture['stack']->public_id
                && $event->broadcastWith() === [
                    'subject' => 'task',
                    'public_id' => $result->public_id,
                ];
        });

        Event::assertNotDispatched(UserWorkspaceChanged::class);
    });

    it('dispatches StackWorkspaceChanged on the stack channel when a comment is created', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
        ]);

        Event::fake([StackWorkspaceChanged::class, UserWorkspaceChanged::class]);

        $result = app(CreateTaskComment::class)->handle(
            $fixture['user'],
            $task,
            CreateTaskCommentData::from([
                'body' => 'Realtime comment body',
                'parent_public_id' => null,
                'mentioned_user_emails' => null,
            ]),
        );

        Event::assertDispatched(StackWorkspaceChanged::class, function (StackWorkspaceChanged $event) use ($fixture, $result, $task): bool {
            return $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'comment'
                && $event->publicId === $result->public_id
                && $event->broadcastAs() === 'WorkspaceChanged'
                && $event->broadcastOn()[0]->name === 'private-stacks.'.$fixture['stack']->public_id
                && $event->broadcastWith() === [
                    'task_public_id' => $task->public_id,
                    'subject' => 'comment',
                    'public_id' => $result->public_id,
                ];
        });

        Event::assertNotDispatched(UserWorkspaceChanged::class);
    });

    it('dispatches UserWorkspaceChanged on the user channel when a todo is created', function (): void {
        $fixture = stackFixture();

        Event::fake([StackWorkspaceChanged::class, UserWorkspaceChanged::class]);

        $result = app(CreateTodo::class)->handle($fixture['admin'], CreateTodoData::from([
            'title' => 'Realtime todo',
            'description' => null,
            'deadline' => null,
            'todo_date' => null,
            'remind_at' => null,
            'task_public_id' => null,
        ]));

        Event::assertDispatched(UserWorkspaceChanged::class, function (UserWorkspaceChanged $event) use ($fixture, $result): bool {
            return $event->userId === $fixture['admin']->id
                && $event->subject === 'todo'
                && $event->publicId === $result->public_id
                && $event->broadcastAs() === 'WorkspaceChanged'
                && $event->broadcastOn()[0]->name === 'private-users.'.$fixture['admin']->id
                && $event->broadcastWith() === [
                    'subject' => 'todo',
                    'public_id' => $result->public_id,
                ];
        });

        Event::assertNotDispatched(StackWorkspaceChanged::class);
    });

    it('dispatches UserWorkspaceChanged when GenerateStandupNoteJob completes', function (): void {
        $fixture = taskFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);

        $note = StandupNote::factory()->queued()->create([
            'stack_id' => $fixture['stack']->id,
            'user_id' => $fixture['user']->id,
            'period_start' => now()->subDay(),
        ]);

        Event::fake([StackWorkspaceChanged::class, UserWorkspaceChanged::class]);

        $job = new GenerateStandupNoteJob($note->id, $fixture['user']->id);
        $job->handle(
            app(CollectStandupActivity::class),
            app(ApplyStackAiCredentials::class),
            app(BroadcastUserChange::class),
        );

        $note->refresh();

        expect($note->status)->toBe(StandupNoteStatus::Completed);

        Event::assertDispatched(UserWorkspaceChanged::class, function (UserWorkspaceChanged $event) use ($fixture, $note): bool {
            return $event->userId === $fixture['user']->id
                && $event->subject === 'standup'
                && $event->publicId === $note->public_id
                && $event->broadcastAs() === 'WorkspaceChanged'
                && $event->broadcastOn()[0]->name === 'private-users.'.$fixture['user']->id
                && $event->broadcastWith() === [
                    'subject' => 'standup',
                    'public_id' => $note->public_id,
                ];
        });

        Event::assertNotDispatched(StackWorkspaceChanged::class);
    });

    it('broadcasts ai_settings without an API key and with a null public_id', function (): void {
        $fixture = stackFixture();

        Event::fake([StackWorkspaceChanged::class, UserWorkspaceChanged::class]);

        app(UpdateAiSettings::class)->handle($fixture['admin'], UpdateAiSettingsData::from([
            'enabled' => true,
            'provider' => AiProvider::Gemini->value,
            'model' => 'gemini-3.6-flash',
            'api_key' => 'sk-secret-must-not-broadcast',
        ]));

        Event::assertDispatched(StackWorkspaceChanged::class, function (StackWorkspaceChanged $event) use ($fixture): bool {
            $payload = $event->broadcastWith();

            return $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'ai_settings'
                && $event->publicId === null
                && $event->broadcastAs() === 'WorkspaceChanged'
                && $event->broadcastOn()[0]->name === 'private-stacks.'.$fixture['stack']->public_id
                && $payload === [
                    'subject' => 'ai_settings',
                    'public_id' => null,
                ]
                && ! array_key_exists('api_key', $payload)
                && ! str_contains(json_encode($payload), 'sk-secret-must-not-broadcast');
        });

        Event::assertNotDispatched(UserWorkspaceChanged::class);
    });
});
