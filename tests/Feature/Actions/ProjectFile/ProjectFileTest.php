<?php

use App\Actions\ProjectFile\AttachProjectFile;
use App\Actions\ProjectFile\Data\AttachProjectFileData;
use App\Actions\ProjectFile\Data\ListProjectFilesData;
use App\Actions\ProjectFile\Data\ReadProjectFileData;
use App\Actions\ProjectFile\Data\RenameProjectFileData;
use App\Actions\ProjectFile\Data\UploadProjectFileData;
use App\Actions\ProjectFile\DeleteProjectFile;
use App\Actions\ProjectFile\DownloadProjectFile;
use App\Actions\ProjectFile\GetProjectFile;
use App\Actions\ProjectFile\ListProjectFiles;
use App\Actions\ProjectFile\PurgeDeletedProjectFiles;
use App\Actions\ProjectFile\ReadProjectFile;
use App\Actions\ProjectFile\RenameProjectFile;
use App\Actions\ProjectFile\SearchProjectFiles;
use App\Actions\ProjectFile\UploadProjectFile;
use App\Actions\ProjectFile\UploadProjectFileVersion;
use App\Ai\Agents\ProjectFileSummaryAgent;
use App\Enums\ContainerVisibility;
use App\Enums\ProjectFilePreview;
use App\Enums\ProjectFileStatus;
use App\Models\ProjectFile;
use App\Models\ProjectFileChunk;
use App\Models\ProjectFileVersion;
use App\Models\StackAiSetting;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A project with a task, and the files disk faked.
 *
 * @return array<string, mixed>
 */
function filesFixture(): array
{
    Storage::fake();
    $fixture = taskFixture();
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Supplier deal']);

    return $fixture;
}

/**
 * A member who can't see the fixture's project, which is invited-only.
 *
 * @param  array<string, mixed>  $fixture
 */
function outsiderOfFilesFixture(array $fixture): User
{
    $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);

    return User::factory()->create(['stack_id' => $fixture['stack']->id]);
}

describe('uploading and reading', function (): void {
    it('refuses to keep a file whose bytes the disk did not store', function (): void {
        $fixture = filesFixture();
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('putFileAs')->andReturnFalse();
        Storage::set((string) config('filesystems.default'), $disk);

        expect(fn () => uploadTextFile($fixture, 'contract.md', contractText()))
            ->toThrow(RuntimeException::class, "couldn't be stored");

        expect(ProjectFile::query()->where('container_id', $fixture['container']->id)->exists())->toBeFalse();
    });

    it('keeps the bytes, then reads a text file into parts with their context, without a summary when there is no AI', function (): void {
        $fixture = filesFixture();

        $file = uploadTextFile($fixture, 'contract.md', contractText());

        $version = ProjectFileVersion::query()->where('file_id', $file->id)->sole();
        expect($version->number)->toBe(1);
        expect($version->size)->toBe(strlen(contractText()));
        expect($version->sha256)->toBe(hash('sha256', contractText()));
        Storage::disk()->assertExists($version->path);

        $file->refresh();
        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect($file->summary)->toBeNull();
        expect($file->container_id)->toBe($fixture['container']->id);

        $chunks = ProjectFileChunk::query()->where('file_id', $file->id)->orderBy('number')->get();
        expect($chunks->count())->toBeGreaterThan(1);
        expect($chunks->last()->heading)->toBe('Termination');
        expect($chunks->last()->context)->toBe('contract.md Termination');
        expect($chunks->every(fn (ProjectFileChunk $chunk): bool => mb_strlen($chunk->content) <= 1500))->toBeTrue();
    });

    it('writes a summary with the stack\'s AI, and puts its first line in each part\'s context', function (): void {
        $fixture = filesFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        ProjectFileSummaryAgent::fake(["The supplier contract with Acme.\nIt covers prices and termination."]);

        $file = uploadTextFile($fixture, 'contract.md', contractText())->refresh();

        expect($file->summary)->toBe("The supplier contract with Acme.\nIt covers prices and termination.");
        expect(ProjectFileChunk::query()->where('file_id', $file->id)->orderByDesc('number')->first()->context)
            ->toBe('contract.md — The supplier contract with Acme. Termination');
    });

    it('still reads the file when the AI fails, only without a summary', function (): void {
        $fixture = filesFixture();
        StackAiSetting::factory()->enabled()->create(['stack_id' => $fixture['stack']->id]);
        ProjectFileSummaryAgent::fake(fn () => throw new RuntimeException('The model is down.'));

        $file = uploadTextFile($fixture, 'notes.txt', 'Meeting notes from Monday.')->refresh();

        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect($file->summary)->toBeNull();
    });

    it('lists a format it can\'t read yet, with no parts, and it still downloads', function (): void {
        $fixture = filesFixture();

        $file = app(UploadProjectFile::class)->handle($fixture['user'], $fixture['container'], UploadedFile::fake()->create('scan.pdf', 20, 'application/pdf'))->refresh();

        expect($file->status)->toBe(ProjectFileStatus::Unreadable);
        expect(ProjectFileChunk::query()->where('file_id', $file->id)->exists())->toBeFalse();
        expect(app(DownloadProjectFile::class)->response($file))->toBeInstanceOf(StreamedResponse::class);

        $data = app(GetProjectFile::class)->file($file, $fixture['user']);
        expect($data->preview)->toBe(ProjectFilePreview::Pdf);
        expect($data->preview_url)->toContain('/files/'.$file->public_id.'/download?inline=1');
    });

    it('puts a file added on a task, or one of its comments, in the task\'s project', function (): void {
        $fixture = filesFixture();
        $comment = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['user']->id]);

        $file = uploadTextFile($fixture, 'notes.md', 'Notes', $fixture['task'], commentPublicId: $comment->public_id);

        expect($file->container_id)->toBe($fixture['container']->id);
        expect($file->task_id)->toBe($fixture['task']->id);
        expect($file->comment_id)->toBe($comment->id);
        expect(app(ListProjectFiles::class)->forTask($fixture['task'], $fixture['user'])->sole()->comment_public_id)->toBe($comment->public_id);
    });

    it('rejects a comment that isn\'t on the task', function (): void {
        $fixture = filesFixture();
        $otherComment = TaskComment::factory()->create(['user_id' => $fixture['user']->id]);

        expectValidationError(fn () => uploadTextFile($fixture, 'notes.md', 'Notes', $fixture['task'], commentPublicId: $otherComment->public_id), 'comment_public_id');
    });

    it('rejects a file over the size limit', function (): void {
        config(['files.max_size_mb' => 1]);

        expectValidationError(fn () => UploadProjectFileData::validateAndCreate(['file' => UploadedFile::fake()->create('big.pdf', 2048)]), 'file');
    });

    it('keeps æ, ø and å in a Windows-1252 export', function (): void {
        $fixture = filesFixture();

        $file = uploadTextFile($fixture, 'prices.csv', mb_convert_encoding("Vare;Pris\nÆblegrød;25\nØl fra Århus;40", 'Windows-1252', 'UTF-8'));

        expect(ProjectFileChunk::query()->where('file_id', $file->id)->sole()->content)->toBe("Vare;Pris\nÆblegrød;25\nØl fra Århus;40");
    });

    it('splits a long block on its lines first', function (): void {
        $fixture = filesFixture();
        $lines = array_map(fn (int $n): string => "Row {$n};".str_repeat('x', 90), range(1, 40));

        $file = uploadTextFile($fixture, 'rows.csv', implode("\n", $lines));

        $chunks = ProjectFileChunk::query()->where('file_id', $file->id)->orderBy('number')->pluck('content');
        expect($chunks->count())->toBeGreaterThan(1);
        expect($chunks->every(fn (string $content): bool => mb_strlen($content) <= 1500 && str_starts_with($content, 'Row ')))->toBeTrue();
        expect($file->refresh()->chunk_count)->toBe($chunks->count());
    });
});

describe('versions, renaming and attaching', function (): void {
    it('reads a new version instead, and keeps the old one', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'The first draft.');
        $first = ProjectFileVersion::query()->where('file_id', $file->id)->sole();

        app(UploadProjectFileVersion::class)->handle($fixture['user'], $file, UploadedFile::fake()->createWithContent('notes.md', 'The final text.'));

        $file->refresh();
        expect(ProjectFileVersion::query()->where('file_id', $file->id)->count())->toBe(2);
        expect(ProjectFileVersion::query()->find($file->current_version_id)->number)->toBe(2);
        Storage::disk()->assertExists($first->path);
        expect(ProjectFileChunk::query()->where('file_id', $file->id)->pluck('content')->all())->toBe(['The final text.']);
        expect(app(GetProjectFile::class)->handle($file, $fixture['user'])->versions[0]->is_current)->toBeTrue();
        expect(app(DownloadProjectFile::class)->version($file, 1)->id)->toBe($first->id);
    });

    it('renames a file without folders in its name', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');

        app(RenameProjectFile::class)->handle($file, RenameProjectFileData::from(['name' => 'Minutes.md']));

        expect($file->refresh()->name)->toBe('Minutes.md');
        expectValidationError(fn () => RenameProjectFileData::validateAndCreate(['name' => '../etc/passwd']), 'name');
    });

    it('shows a file on a task in its project, takes it off again, and refuses a task elsewhere', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');

        app(AttachProjectFile::class)->handle($fixture['user'], $file, AttachProjectFileData::from(['task_public_id' => $fixture['task']->public_id]));
        expect($file->refresh()->task_id)->toBe($fixture['task']->id);
        expect(app(ListProjectFiles::class)->handle($fixture['container'], $fixture['user'], ListProjectFilesData::from(['attached_to_tasks' => true])))->toHaveCount(1);

        app(AttachProjectFile::class)->handle($fixture['user'], $file, AttachProjectFileData::from([]));
        expect($file->refresh()->task_id)->toBeNull();

        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $otherTask = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create();
        expectValidationError(fn () => app(AttachProjectFile::class)->handle($fixture['user'], $file, AttachProjectFileData::from(['task_public_id' => $otherTask->public_id])), 'task_public_id');
    });
});

describe('who may see, download and delete', function (): void {
    it('lists a task\'s files only from the projects the person can see', function (): void {
        $fixture = filesFixture();
        $public = secondaryTaskContainerFixture($fixture['stack']);
        $public['container']->update(['visibility' => ContainerVisibility::Stack]);
        TaskContainerPlacement::factory()->create(['task_id' => $fixture['task']->id, 'container_id' => $public['container']->id, 'status_id' => $public['open']->id]);
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $private = uploadTextFile($fixture, 'salaries.md', 'Salaries', $fixture['task']);

        expect($private->container_id)->toBe($fixture['container']->id);
        expect(app(ListProjectFiles::class)->forTask($fixture['task'], $fixture['user']))->toHaveCount(1);
        expect(app(ListProjectFiles::class)->forTask($fixture['task'], $member))->toBeEmpty();
    });

    it('puts a file added on a task into the project the uploader sees the task in', function (): void {
        $fixture = filesFixture();
        $public = secondaryTaskContainerFixture($fixture['stack']);
        $public['container']->update(['visibility' => ContainerVisibility::Stack]);
        TaskContainerPlacement::factory()->create(['task_id' => $fixture['task']->id, 'container_id' => $public['container']->id, 'status_id' => $public['open']->id]);
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $file = uploadTextFile($fixture, 'notes.md', 'Notes', $fixture['task'], uploader: $member);

        expect($file->container_id)->toBe($public['container']->id);
        expect(app(ListProjectFiles::class)->forTask($fixture['task'], $member)->sole()->public_id)->toBe($file->public_id);
    });

    it('lets only those who can see the project see and download its files', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');
        $outsider = outsiderOfFilesFixture($fixture);

        expect(Gate::forUser($fixture['user'])->allows('view', $file->fresh()))->toBeTrue();
        expect(Gate::forUser($outsider)->allows('view', $file->fresh()))->toBeFalse();
    });

    it('lets the uploader and stack admins delete a file, and nobody else', function (): void {
        $fixture = filesFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $other = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach([$member->id, $other->id]);
        $file = uploadTextFile($fixture, 'notes.md', 'Notes', uploader: $member)->fresh();

        expect(Gate::forUser($member)->allows('delete', $file))->toBeTrue();
        expect(app(GetProjectFile::class)->file($file, $member)->can_delete)->toBeTrue();
        expect(app(GetProjectFile::class)->file($file, $other)->can_delete)->toBeFalse();
        expect(Gate::forUser($fixture['user'])->allows('delete', $file))->toBeTrue();
        expect(Gate::forUser($other)->allows('delete', $file))->toBeFalse();
        expect(Gate::forUser($other)->allows('update', $file))->toBeTrue();
    });

    it('hands out a short-lived signed link, never a lasting one', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');

        $link = app(DownloadProjectFile::class)->link($file);

        expect($link->url)->toContain('/files/'.$file->public_id.'/download/signed')->toContain('expires=')->toContain('signature=');
        expect($link->expires_in_minutes)->toBe(5);
    });

    it('sends a download as an attachment of a safe type, with its name as it is', function (): void {
        $fixture = filesFixture();
        $page = uploadTextFile($fixture, 'Tilbud på æbler.html', '<script>alert(1)</script>');

        $headers = app(DownloadProjectFile::class)->response($page, inline: true)->headers;

        expect($headers->get('Content-Type'))->toBe('application/octet-stream');
        expect($headers->get('Content-Disposition'))->toStartWith('attachment;')->toContain("filename*=utf-8''Tilbud%20p%C3%A5%20%C3%A6bler.html");
        expect($headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('shows a PDF or an image inline, sandboxed, when asked', function (): void {
        $fixture = filesFixture();
        $file = app(UploadProjectFile::class)->handle($fixture['user'], $fixture['container'], UploadedFile::fake()->create('plan.pdf', 5, 'application/pdf'));

        $headers = app(DownloadProjectFile::class)->response($file, inline: true)->headers;

        expect($headers->get('Content-Type'))->toBe('application/pdf');
        expect($headers->get('Content-Disposition'))->toStartWith('inline;');
        expect($headers->get('Content-Security-Policy'))->toBe('sandbox');
        expect($headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('takes a deleted file out of search at once, and its bytes after 30 days', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'Quarterly budget figures');
        $path = ProjectFileVersion::query()->where('file_id', $file->id)->sole()->path;

        app(DeleteProjectFile::class)->handle($file);

        expect(app(SearchProjectFiles::class)->handle([$fixture['container']->id], 'budget'))->toBeEmpty();
        app(PurgeDeletedProjectFiles::class)->handle();
        Storage::disk()->assertExists($path);

        ProjectFile::withTrashed()->whereKey($file->id)->update(['deleted_at' => now()->subDays(31)]);
        app(PurgeDeletedProjectFiles::class)->handle();

        Storage::disk()->assertMissing($path);
        expect(ProjectFile::withTrashed()->whereKey($file->id)->exists())->toBeFalse();
    });
});

describe('searching and reading', function (): void {
    it('finds parts by every word, in their text or context, only in the projects given', function (): void {
        $fixture = filesFixture();
        $file = uploadTextFile($fixture, 'contract.md', contractText());
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        uploadTextFile($fixture, 'other.md', "It may be ended with three months' notice.", $elsewhere['container']);

        $hits = app(SearchProjectFiles::class)->handle([$fixture['container']->id], 'months notice');

        expect($hits)->toHaveCount(1);
        expect($hits[0]->file_public_id)->toBe($file->public_id);
        expect($hits[0]->heading)->toBe('Termination');
        expect($hits[0]->snippet)->toContain('three months');
        expect(app(SearchProjectFiles::class)->handle([$fixture['container']->id], 'contract termination'))->toHaveCount(1);
        expect(app(SearchProjectFiles::class)->handle([$fixture['container']->id], 'contract.md'))->not->toBeEmpty();
        expect(app(SearchProjectFiles::class)->handle([$fixture['container']->id], 'notice holidays'))->toBeEmpty();
    });

    it('searches only the projects the person can see', function (): void {
        $fixture = filesFixture();
        uploadTextFile($fixture, 'contract.md', contractText());
        $outsider = outsiderOfFilesFixture($fixture);

        expect(app(SearchProjectFiles::class)->forViewer($fixture['user'], 'notice'))->toHaveCount(1);
        expect(app(SearchProjectFiles::class)->forViewer($outsider, 'notice'))->toBeEmpty();
    });

    it('reads a short file whole, and a long one by its parts', function (): void {
        $fixture = filesFixture();
        $short = uploadTextFile($fixture, 'short.md', "One.\n\nTwo.");
        $long = uploadTextFile($fixture, 'long.md', implode("\n\n", array_map(fn (int $n): string => "Part {$n} ".str_repeat('x', 1400), range(1, 30))));

        $whole = app(ReadProjectFile::class)->handle($short);
        expect($whole->chunks)->toHaveCount(1);
        expect($whole->has_more)->toBeFalse();

        $start = app(ReadProjectFile::class)->handle($long);
        expect($start->chunk_count)->toBe(30);
        expect($start->to_chunk)->toBe(ReadProjectFile::MAX_CHUNKS);
        expect($start->has_more)->toBeTrue();

        $range = app(ReadProjectFile::class)->handle($long, ReadProjectFileData::from(['from_chunk' => 29, 'to_chunk' => 40]));
        expect(array_map(fn ($chunk): int => $chunk->number, $range->chunks))->toBe([29, 30]);
        expect($range->has_more)->toBeFalse();
    });
});
