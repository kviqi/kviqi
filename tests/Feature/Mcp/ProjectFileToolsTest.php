<?php

use App\Enums\ProjectFileStatus;
use App\Mcp\Resources\ProjectFileResource;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\AttachProjectFile;
use App\Mcp\Tools\Personal\DeleteProjectFile;
use App\Mcp\Tools\Personal\DownloadProjectFile;
use App\Mcp\Tools\Personal\RenameProjectFile;
use App\Mcp\Tools\Personal\UploadProjectFile;
use App\Mcp\Tools\Personal\UploadProjectFileVersion;
use App\Models\ProjectFile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * The files disk faked, and a project with a task that the fixture's admin can see.
 *
 * @return array<string, mixed>
 */
function personalFilesFixture(): array
{
    Storage::fake();
    $fixture = taskFixture();
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

    return $fixture;
}

describe('the personal MCP', function (): void {
    it('uploads a text file to a project, and reads it', function (): void {
        $fixture = personalFilesFixture();

        $response = PersonalServer::actingAs($fixture['user'])->tool(UploadProjectFile::class, [
            'project' => $fixture['container']->public_id,
            'name' => 'notes.md',
            'content' => "# Notes\n\nShip on Friday.",
        ])->assertOk();

        $file = ProjectFile::query()->where('name', 'notes.md')->where('container_id', $fixture['container']->id)->sole();
        $response->assertStructuredContentPath('public_id', $file->public_id);
        expect($file->status)->toBe(ProjectFileStatus::Ready);

        PersonalServer::actingAs($fixture['user'])->resource(ProjectFileResource::class, [
            'project' => $fixture['container']->public_id,
            'file' => $file->public_id,
        ])->assertOk()->assertSee('Ship on Friday.');
    });

    it('uploads base64 on a task, adds a version, renames, attaches and gives a download link', function (): void {
        $fixture = personalFilesFixture();
        $server = PersonalServer::actingAs($fixture['user']);

        $server->tool(UploadProjectFile::class, [
            'task' => $fixture['task']->public_id,
            'name' => 'logo.png',
            'content_base64' => base64_encode('not really a png'),
            'mime_type' => 'image/png',
        ])->assertOk()->assertStructuredContentPath('task_public_id', $fixture['task']->public_id)->assertStructuredContentPath('status', ProjectFileStatus::Unreadable->value);
        $file = ProjectFile::query()->where('task_id', $fixture['task']->id)->sole();

        $server->tool(UploadProjectFileVersion::class, ['file' => $file->public_id, 'content_base64' => base64_encode('still not')])->assertOk()->assertStructuredContentPath('version_number', 2);
        $server->tool(RenameProjectFile::class, ['file' => $file->public_id, 'name' => 'brand.png'])->assertOk()->assertStructuredContentPath('name', 'brand.png');
        $server->tool(AttachProjectFile::class, ['file' => $file->public_id])->assertOk()->assertStructuredContentPath('task_public_id', null);
        $server->tool(DownloadProjectFile::class, ['file' => $file->public_id, 'version' => 1])->assertOk()->assertSee('download/signed');
    });

    it('refuses bad base64, and deleting someone else\'s file for a member', function (): void {
        $fixture = personalFilesFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($member);
        $file = uploadTextFile($fixture, 'notes.md', 'Notes');

        PersonalServer::actingAs($member)->tool(UploadProjectFile::class, [
            'project' => $fixture['container']->public_id,
            'name' => 'x.bin',
            'content_base64' => '***',
        ])->assertHasErrors(['That is not valid base64.']);
        config(['files.mcp_max_size_mb' => 1]);
        PersonalServer::actingAs($member)->tool(UploadProjectFile::class, [
            'project' => $fixture['container']->public_id,
            'name' => 'big.txt',
            'content' => str_repeat('a', 1024 * 1024 + 1),
        ])->assertHasErrors(['The file must have contents, and be at most 1 MB here.']);
        PersonalServer::actingAs($member)->tool(DeleteProjectFile::class, ['file' => $file->public_id])->assertHasErrors();
        expect($file->fresh()->trashed())->toBeFalse();

        PersonalServer::actingAs($fixture['user'])->tool(DeleteProjectFile::class, ['file' => $file->public_id])->assertOk();
        expect(ProjectFile::withTrashed()->find($file->id)->trashed())->toBeTrue();
    });
});
