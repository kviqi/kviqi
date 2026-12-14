<?php

use App\Models\ProjectFile;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The screens upload with JSON requests, so these answer with the file rather than redirect.
 */
describe('project file uploads on the web', function (): void {
    beforeEach(function (): void {
        Storage::fake();
    });

    it('adds a file to a project and returns it', function (): void {
        $fixture = taskFixture();

        $this->actingAs($fixture['user'])
            ->post(route('containers.files.store', $fixture['container']->public_id), [
                'file' => UploadedFile::fake()->createWithContent('notes.md', "# Notes\n\nHello."),
            ], ['Accept' => 'application/json'])
            ->assertSuccessful()
            ->assertJsonPath('name', 'notes.md')
            ->assertJsonPath('version_number', 1);
    });

    it('adds a version of a file and returns the file', function (): void {
        $fixture = taskFixture();
        $this->actingAs($fixture['user'])->post(route('containers.files.store', $fixture['container']->public_id), [
            'file' => UploadedFile::fake()->createWithContent('notes.md', 'One'),
        ], ['Accept' => 'application/json']);
        $file = ProjectFile::query()->where('container_id', $fixture['container']->id)->latest('id')->firstOrFail();

        $this->post(route('files.versions.store', $file->public_id), [
            'file' => UploadedFile::fake()->createWithContent('notes.md', 'Two'),
        ], ['Accept' => 'application/json'])
            ->assertSuccessful()
            ->assertJsonPath('public_id', $file->public_id)
            ->assertJsonPath('version_number', 2);
    });

    it('attaches a file on a task to one of its comments and returns it', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $comment = TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $fixture['user']->id]);
        $uploaded = $this->actingAs($fixture['user'])->post(route('tasks.files.store', $task->public_id), [
            'file' => UploadedFile::fake()->createWithContent('quote.txt', 'A quote'),
        ], ['Accept' => 'application/json'])->assertSuccessful();

        $this->putJson(route('files.attach', $uploaded->json('public_id')), [
            'task_public_id' => $task->public_id,
            'comment_public_id' => $comment->public_id,
        ])
            ->assertSuccessful()
            ->assertJsonPath('task_public_id', $task->public_id)
            ->assertJsonPath('comment_public_id', $comment->public_id);
    });

    it('uploads a screenshot onto a task with an inline image preview', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $uploaded = $this->actingAs($fixture['user'])->post(route('tasks.files.store', $task->public_id), [
            'file' => UploadedFile::fake()->create('screenshot-2026-12-14-20-30-15.png', 16, 'image/png'),
        ], ['Accept' => 'application/json'])
            ->assertSuccessful()
            ->assertJsonPath('name', 'screenshot-2026-12-14-20-30-15.png')
            ->assertJsonPath('task_public_id', $task->public_id)
            ->assertJsonPath('preview', 'image');

        $previewUrl = $uploaded->json('preview_url');

        expect($previewUrl)->toBeString()->toContain('inline=1');

        $this->actingAs($fixture['user'])
            ->get($previewUrl)
            ->assertSuccessful()
            ->assertHeader('Content-Type', 'image/png');
    });
});
