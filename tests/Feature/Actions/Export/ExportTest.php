<?php

use App\Actions\Export\DownloadExport;
use App\Actions\Export\Helpers\ExportColumns;
use App\Actions\Export\ListExports;
use App\Actions\Export\PurgeExpiredExports;
use App\Actions\Export\StartPersonalExport;
use App\Actions\Export\StartStackExport;
use App\Enums\ContainerType;
use App\Enums\ContainerVisibility;
use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Enums\StackRole;
use App\Jobs\BuildExportJob;
use App\Mail\ExportReadyEmail;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\StartMyExport;
use App\Mcp\Tools\Personal\StartStackExport as StartStackExportTool;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiRoutine;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ProjectNote;
use App\Models\SprintSeries;
use App\Models\StackAiSetting;
use App\Models\StackExport;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskContainerPlacement;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A stack with one of every kind, a second stack with its own task, and known secrets.
 *
 * @return array<string, mixed>
 */
function exportFixture(): array
{
    Storage::fake();
    $fixture = filesFixture();
    $stackId = $fixture['stack']->id;
    $admin = $fixture['user'];
    $member = User::factory()->create(['stack_id' => $stackId]);
    $fixture['container']->update(['type' => ContainerType::Project]);

    $fixture['member'] = $member;
    $fixture['sprint'] = Container::factory()->create(['stack_id' => $stackId, 'status_set_id' => $fixture['set']->id, 'type' => ContainerType::Sprint]);
    $fixture['list'] = Container::factory()->create(['stack_id' => $stackId, 'status_set_id' => $fixture['set']->id, 'type' => ContainerType::List]);
    $fixture['subtask'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $fixture['task']->id]);
    $fixture['deletedTask'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Gone task']);
    $fixture['deletedTask']->delete();
    $fixture['container']->users()->attach($member);
    $fixture['task']->assignees()->attach($member);
    $fixture['comment'] = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $member->id, 'body' => 'Member comment']);
    $fixture['adminComment'] = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $admin->id, 'body' => 'Admin comment']);
    $fixture['todo'] = Todo::factory()->create(['user_id' => $member->id, 'title' => 'Private todo of member']);
    $fixture['chat'] = Conversation::factory()->chat($admin, $member)->create();
    $fixture['chatMessage'] = ConversationMessage::factory()->create(['conversation_id' => $fixture['chat']->id, 'user_id' => $admin->id, 'body' => 'Hello group']);
    $fixture['direct'] = Conversation::factory()->between($admin, $member)->create();
    $fixture['directMessage'] = ConversationMessage::factory()->create(['conversation_id' => $fixture['direct']->id, 'user_id' => $member->id, 'body' => 'Private direct message']);
    $fixture['note'] = ProjectNote::factory()->create(['container_id' => $fixture['container']->id, 'user_id' => $admin->id]);
    $fixture['agent'] = AiAgent::factory()->ownedBy($member)->create(['stack_id' => $stackId]);
    $fixture['routine'] = AiRoutine::factory()->create(['agent_id' => $fixture['agent']->id]);
    $fixture['file'] = uploadTextFile($fixture, 'contract.md', contractText());
    $fixture['memberFile'] = uploadTextFile($fixture, 'notes.txt', 'member bytes', uploader: $member);

    StackAiSetting::factory()->create(['stack_id' => $stackId, 'api_key' => 'SECRET-AI-KEY-123']);
    AiConnection::factory()->create(['stack_id' => $stackId, 'token' => 'SECRET-CONNECTION-TOKEN-456']);

    $other = secondaryTaskContainerFixture();
    $fixture['otherTask'] = Task::factory()->for($other['container'])->for($other['open'], 'status')->create(['title' => 'Other stack secret plan']);

    return $fixture;
}

/**
 * Every file in an export's zip, by name.
 *
 * @return array<string, string>
 */
function exportZipEntries(StackExport $export): array
{
    $export->refresh();
    $path = tempnam(sys_get_temp_dir(), 'export-test');
    file_put_contents($path, Storage::disk($export->disk)->get($export->path));
    $zip = new ZipArchive;
    $zip->open($path);
    $entries = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = (string) $zip->getNameIndex($index);
        $entries[$name] = (string) $zip->getFromIndex($index);
    }

    $zip->close();
    unlink($path);

    return $entries;
}

/**
 * The ids in one JSON file of a zip.
 *
 * @param  array<string, string>  $entries
 * @return list<int>
 */
function exportIds(array $entries, string $kind): array
{
    return array_map(fn (array $row): int => (int) $row['id'], json_decode($entries["{$kind}.json"], true));
}

describe('exporting the stack', function (): void {
    it('lists every column of every exported table as allowed or omitted', function (): void {
        foreach (ExportColumns::TABLES as $table => $columns) {
            $listed = [...$columns['allowed'], ...$columns['omitted']];

            expect(array_intersect($columns['allowed'], $columns['omitted']))->toBe([], "{$table} lists a column twice");
            expect(collect(Schema::getColumnListing($table))->sort()->values()->all())
                ->toBe(collect($listed)->sort()->values()->all(), "{$table} has a column that is neither allowed nor omitted");
        }
    });

    it('builds a zip with every kind, ids kept, files byte for byte, and nothing from another stack, no direct messages, no todos and no secrets', function (): void {
        $fixture = exportFixture();
        config(['mail.default' => 'smtp']);
        Mail::fake();

        // A project only invited people can open still goes in: a stack export has everything.
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $series = SprintSeries::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $fixture['sprint']->update(['sprint_series_id' => $series->id]);
        $placement = TaskContainerPlacement::factory()->create(['task_id' => $fixture['task']->id, 'container_id' => $fixture['list']->id, 'status_id' => $fixture['open']->id]);

        $data = app(StartStackExport::class)->handle($fixture['user']);

        $export = StackExport::query()->where('public_id', $data->id)->sole();
        expect($export->status)->toBe(ExportStatus::Ready);
        expect($export->expires_at->isFuture())->toBeTrue();

        $entries = exportZipEntries($export);

        foreach (['projects', 'sprints', 'lists', 'tasks', 'subtasks', 'task_assignees', 'task_placements', 'sprint_series', 'tags', 'task_tags', 'comments', 'chats', 'chat_messages', 'notes', 'agents', 'routines', 'users', 'teams', 'status_sets', 'statuses', 'files', 'manifest'] as $kind) {
            expect($entries)->toHaveKey("{$kind}.json");
        }

        expect(exportIds($entries, 'task_placements'))->toBe([$placement->id])
            ->and(exportIds($entries, 'sprint_series'))->toBe([$series->id]);

        // What the exported rows point at resolves inside the zip.
        expect(exportIds($entries, 'users'))->toContain($fixture['user']->id, $fixture['member']->id);
        expect(exportIds($entries, 'status_sets'))->toBe([$fixture['set']->id]);
        expect(exportIds($entries, 'statuses'))->toContain($fixture['open']->id);
        expect(json_decode($entries['task_assignees.json'], true))->toBe([['task_id' => $fixture['task']->id, 'user_id' => $fixture['member']->id]]);

        expect(exportIds($entries, 'projects'))->toBe([$fixture['container']->id]);
        expect(exportIds($entries, 'sprints'))->toBe([$fixture['sprint']->id]);
        expect(exportIds($entries, 'lists'))->toBe([$fixture['list']->id]);
        expect(exportIds($entries, 'tasks'))->toBe([$fixture['task']->id]);
        expect(exportIds($entries, 'subtasks'))->toBe([$fixture['subtask']->id]);
        expect(exportIds($entries, 'comments'))->toEqualCanonicalizing([$fixture['comment']->id, $fixture['adminComment']->id]);
        expect(exportIds($entries, 'chats'))->toBe([$fixture['chat']->id]);
        expect(exportIds($entries, 'chat_messages'))->toBe([$fixture['chatMessage']->id]);
        expect(exportIds($entries, 'notes'))->toBe([$fixture['note']->id]);
        expect(exportIds($entries, 'agents'))->toContain($fixture['agent']->id);
        expect(exportIds($entries, 'routines'))->toBe([$fixture['routine']->id]);
        expect($entries)->not->toHaveKey('todos.json');

        $files = collect(json_decode($entries['files.json'], true))->keyBy('public_id');
        expect($files)->toHaveCount(2);
        $contract = $files[$fixture['file']->public_id];
        expect($entries[$contract['export_path']])->toBe(contractText());
        expect($contract['version']['sha256'])->toBe(hash('sha256', contractText()));

        $manifest = json_decode($entries['manifest.json'], true);
        expect($manifest['scope'])->toBe('stack');
        expect($manifest['counts']['tasks'])->toBe(1);
        expect($manifest['skipped_files'])->toBe([]);

        $everything = implode("\n", $entries);
        expect($everything)
            ->not->toContain('Other stack secret plan')
            ->not->toContain('Gone task')
            ->not->toContain('Private direct message')
            ->not->toContain('Private todo of member')
            ->not->toContain('SECRET-AI-KEY-123')
            ->not->toContain('SECRET-CONNECTION-TOKEN-456')
            ->not->toContain($fixture['user']->password);

        Mail::assertSent(ExportReadyEmail::class, fn (ExportReadyEmail $mail): bool => $mail->hasTo($fixture['user']->email) && $mail->downloadUrl !== null);
    });

    it('lets only stack admins start it, one at a time', function (): void {
        $fixture = stackFixture();

        expect(fn () => app(StartStackExport::class)->handle($fixture['member']))->toThrow(AuthorizationException::class);

        StackExport::factory()->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id, 'status' => ExportStatus::Building]);

        expect(fn () => app(StartStackExport::class)->handle($fixture['admin']))->toThrow(ValidationException::class);
    });

    it('fails an export stuck building or waiting in the queue, so a new one can start', function (string $status, string $staleAt): void {
        Storage::fake();
        $fixture = stackFixture();
        $stuck = StackExport::factory()->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id, 'status' => ExportStatus::from($status)]);
        StackExport::query()->withoutGlobalScope('stack')->whereKey($stuck->id)->update([$staleAt => now()->subHours(2)]);

        app(StartStackExport::class)->handle($fixture['admin']);

        $stuck = StackExport::query()->withoutGlobalScope('stack')->findOrFail($stuck->id);
        expect($stuck->status)->toBe(ExportStatus::Failed);
        expect($stuck->expires_at)->not->toBeNull();
    })->with([
        'building' => ['building', 'updated_at'],
        'queued' => ['queued', 'created_at'],
    ]);

    it('fails a stuck export when the page lists them, so it can be started again', function (): void {
        $fixture = stackFixture();
        $stuck = StackExport::factory()->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id, 'status' => ExportStatus::Queued]);
        StackExport::query()->withoutGlobalScope('stack')->whereKey($stuck->id)->update(['created_at' => now()->subHours(2)]);

        $listed = app(ListExports::class)->handle($fixture['admin'], ExportScope::Stack);

        expect($listed[0]->status)->toBe(ExportStatus::Failed);
    });

    it('stores the zip on the private disk when the default disk serves its files publicly', function (): void {
        Storage::fake('public');
        Storage::fake('local');
        config(['filesystems.default' => 'public']);
        $fixture = stackFixture();

        $data = app(StartStackExport::class)->handle($fixture['admin']);

        $export = StackExport::query()->withoutGlobalScope('stack')->where('public_id', $data->id)->sole();
        expect($export->disk)->toBe('local');
        Storage::disk('local')->assertExists($export->path);
        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('keeps a file whose stored bytes are missing as a record, and lists it as skipped', function (): void {
        $fixture = exportFixture();
        $version = DB::table('project_file_versions')->where('id', $fixture['memberFile']->current_version_id)->sole();
        Storage::disk($version->disk)->delete($version->path);

        $data = app(StartStackExport::class)->handle($fixture['user']);
        $entries = exportZipEntries(StackExport::query()->where('public_id', $data->id)->sole());

        $files = collect(json_decode($entries['files.json'], true))->keyBy('public_id');
        expect($files[$fixture['memberFile']->public_id]['export_path'])->toBeNull();
        expect($files[$fixture['file']->public_id]['export_path'])->not->toBeNull();

        $skipped = json_decode($entries['manifest.json'], true)['skipped_files'];
        expect(array_column($skipped, 'public_id'))->toBe([$fixture['memberFile']->public_id]);
    });

    it('records a failure in plain words, keeps the detail out of it, and emails it', function (): void {
        $fixture = stackFixture();
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $export = StackExport::factory()->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id, 'status' => ExportStatus::Building]);

        (new BuildExportJob($export->id))->failed(new RuntimeException('SQLSTATE[42S02] /var/secret/path'));

        $export = StackExport::query()->withoutGlobalScope('stack')->findOrFail($export->id);
        expect($export->status)->toBe(ExportStatus::Failed);
        expect($export->error)->toBe(BuildExportJob::FAILED_MESSAGE);
        expect($export->expires_at)->not->toBeNull();

        Mail::assertSent(ExportReadyEmail::class, fn (ExportReadyEmail $mail): bool => $mail->downloadUrl === null && $mail->error === BuildExportJob::FAILED_MESSAGE);
    });
});

describe('exporting your own data', function (): void {
    it('has only the person\'s own records, their direct messages included', function (): void {
        $fixture = exportFixture();

        $data = app(StartPersonalExport::class)->handle($fixture['member']);
        $entries = exportZipEntries(StackExport::query()->where('public_id', $data->id)->sole());

        expect($data->scope)->toBe(ExportScope::Person);
        expect(json_decode($entries['profile.json'], true)['email'])->toBe($fixture['member']->email);
        expect(exportIds($entries, 'tasks'))->toBe([$fixture['task']->id]);
        expect(exportIds($entries, 'comments'))->toBe([$fixture['comment']->id]);
        expect(exportIds($entries, 'todos'))->toBe([$fixture['todo']->id]);
        expect(exportIds($entries, 'chats'))->toEqualCanonicalizing([$fixture['chat']->id, $fixture['direct']->id]);
        expect(exportIds($entries, 'chat_messages'))->toBe([$fixture['directMessage']->id]);
        expect(exportIds($entries, 'notes'))->toBe([]);
        expect(exportIds($entries, 'agents'))->toBe([$fixture['agent']->id]);
        expect(exportIds($entries, 'routines'))->toBe([$fixture['routine']->id]);
        expect(collect(json_decode($entries['files.json'], true))->pluck('public_id')->all())->toBe([$fixture['memberFile']->public_id]);
        expect($entries)->not->toHaveKey('projects.json');
        expect(implode("\n", $entries))->not->toContain('Admin comment')->not->toContain('Hello group');
    });

    it('leaves out tasks they are still assigned to but can no longer open', function (): void {
        $fixture = exportFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $fixture['container']->users()->detach($fixture['member']);

        $data = app(StartPersonalExport::class)->handle($fixture['member']);
        $entries = exportZipEntries(StackExport::query()->where('public_id', $data->id)->sole());

        expect(exportIds($entries, 'tasks'))->toBe([])
            ->and(exportIds($entries, 'task_assignees'))->toBe([])
            ->and($entries['tasks.json'])->not->toContain($fixture['task']->title);
    });
});

describe('downloading and purging', function (): void {
    it('downloads only for the person who started it, until it expires', function (): void {
        Storage::fake();
        $fixture = stackFixture();
        Storage::put('exports/test.zip', 'zip bytes');
        $export = StackExport::factory()->ready()->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id]);

        $response = app(DownloadExport::class)->handle($fixture['admin'], $export->public_id);
        expect($response->getStatusCode())->toBe(200);

        expect(fn () => app(DownloadExport::class)->handle($fixture['member'], $export->public_id))->toThrow(AuthorizationException::class);

        $export->update(['expires_at' => now()->subMinute()]);
        expect(fn () => app(DownloadExport::class)->handle($fixture['admin'], $export->public_id))->toThrow(NotFoundHttpException::class);
    });

    it('stops a stack export downloading once its starter is no longer an admin of the stack', function (): void {
        Storage::fake();
        $fixture = stackFixture();
        Storage::put('exports/test.zip', 'zip bytes');
        $export = StackExport::factory()->ready()->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id]);

        $fixture['admin']->update(['stack_role' => StackRole::Member]);

        expect(fn () => app(DownloadExport::class)->handle($fixture['admin']->refresh(), $export->public_id))->toThrow(AuthorizationException::class);
    });

    it('purges expired exports with their zips', function (): void {
        Storage::fake();
        $fixture = stackFixture();
        Storage::put('exports/old.zip', 'old');
        Storage::put('exports/new.zip', 'new');
        $old = StackExport::factory()->ready('exports/old.zip')->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id, 'expires_at' => now()->subDay()]);
        $new = StackExport::factory()->ready('exports/new.zip')->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['admin']->id]);

        expect(app(PurgeExpiredExports::class)->handle($fixture['stack']->id))->toBe(1);

        expect(StackExport::query()->withoutGlobalScope('stack')->whereKey($old->id)->exists())->toBeFalse();
        expect(StackExport::query()->withoutGlobalScope('stack')->whereKey($new->id)->exists())->toBeTrue();
        Storage::assertMissing('exports/old.zip');
        Storage::assertExists('exports/new.zip');
    });

    it('purges the export of someone whose account was deleted, with its zip', function (): void {
        Storage::fake();
        $fixture = stackFixture();
        Storage::put('exports/theirs.zip', 'zip bytes');
        $export = StackExport::factory()->ready('exports/theirs.zip')->create(['stack_id' => $fixture['stack']->id, 'user_id' => $fixture['member']->id]);

        $fixture['member']->delete();
        app(PurgeExpiredExports::class)->handle($fixture['stack']->id);

        expect(StackExport::query()->withoutGlobalScope('stack')->whereKey($export->id)->exists())->toBeFalse();
        Storage::assertMissing('exports/theirs.zip');
    });
});

describe('Personal MCP export tools', function (): void {
    it('starts a personal export for anyone, and the stack export only for admins', function (): void {
        Storage::fake();
        $fixture = stackFixture();

        PersonalServer::actingAs($fixture['member'])->tool(StartStackExportTool::class)->assertNotRegistered();
        PersonalServer::actingAs($fixture['member'])->tool(StartMyExport::class)->assertOk()->assertStructuredContentPath('scope', 'person');
        PersonalServer::actingAs($fixture['admin'])->tool(StartStackExportTool::class)->assertOk()->assertStructuredContentPath('scope', 'stack');
    });
});
