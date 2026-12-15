<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\Data\ProposedFileData;
use App\Actions\AgentApproval\Data\SaveProjectFileData;
use App\Actions\AgentApproval\GetProposedFileText;
use App\Actions\AgentApproval\Helpers\BuildAgentApprovalData;
use App\Actions\AgentGateway\IssueRunToken;
use App\Actions\ProjectFile\GetProjectFile;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\ContainerVisibility;
use App\Enums\GatewayTool;
use App\Enums\ProjectFileStatus;
use App\Enums\RoutinePermission;
use App\Mcp\Access\ToolAccess;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\DecideApproval;
use App\Mcp\Tools\SaveProjectFile;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\ProjectFile;
use App\Models\ProjectFileChunk;
use App\Models\ProjectFileVersion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * The gateway fixture, with the files disk faked.
 *
 * @param  array<string, mixed>  $runAttributes
 * @return array<string, mixed>
 */
function savingRunFixture(array $runAttributes = []): array
{
    Storage::fake();

    return agentGatewayFixture($runAttributes);
}

/**
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $arguments
 */
function saveFileArguments(array $fixture, array $arguments = []): array
{
    return [
        'project' => $fixture['container']->public_id,
        'name' => 'weekly-report.md',
        'content' => "# Weekly report\n\nThe export ships on Friday.",
        ...$arguments,
    ];
}

function latestFileApproval(): AiApproval
{
    return AiApproval::query()->where('kind', AgentApprovalKind::SaveProjectFile)->latest('id')->firstOrFail();
}

describe('save_project_file on an ordinary run', function (): void {
    it('asks first by default, and approving saves the file by the agent, for the requester, on the run\'s task', function (): void {
        $fixture = savingRunFixture();

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture))
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        expect(ProjectFile::query()->exists())->toBeFalse();
        $decided = app(ApproveAgentAction::class)->handle($fixture['requester'], latestFileApproval());

        expect($decided->status)->toBe(AgentApprovalStatus::Approved);
        $file = ProjectFile::query()->where('container_id', $fixture['container']->id)->sole();
        expect($file->name)->toBe('weekly-report.md');
        expect($file->uploaded_by)->toBe($fixture['agent']->user_id);
        expect($file->requested_by)->toBe($fixture['requester']->id);
        expect($file->task_id)->toBe($fixture['task']->id);
        expect($file->status)->toBe(ProjectFileStatus::Ready);
        expect(ProjectFileChunk::query()->where('file_id', $file->id)->exists())->toBeTrue();
        expect(app(GetProjectFile::class)->file($file, $fixture['requester']))
            ->can_delete->toBeTrue()
            ->requested_by->name->toBe($fixture['requester']->name);
    });

    it('saves a new version of a file in the project', function (): void {
        $fixture = savingRunFixture();
        $file = uploadTextFile($fixture, 'notes.md', 'First notes', uploader: $fixture['requester']);

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['file' => $file->public_id, 'content' => 'Second notes']))->assertOk();
        app(ApproveAgentAction::class)->handle($fixture['requester'], latestFileApproval());

        expect(ProjectFileVersion::query()->where('file_id', $file->id)->count())->toBe(2);
        expect(ProjectFile::query()->count())->toBe(1);
    });

    it('adds .md to a name without an extension, and refuses other extensions and too much text', function (): void {
        $fixture = savingRunFixture();

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['name' => 'minutes']))->assertOk();
        expect(latestFileApproval()->action['name'])->toBe('minutes.md');

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['name' => 'report.pdf']))
            ->assertHasErrors(['You can save Markdown (.md) and text (.txt) files only.']);
        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['content' => str_repeat('a', SaveProjectFileData::MAX_CONTENT_BYTES + 1)]))
            ->assertHasErrors(['A file you save may be at most 1 MB of text.']);
        expectValidationError(fn () => SaveProjectFileData::validateAndCreate(['name' => "invoice\u{202E}dm.txt", 'content' => 'x']), 'name');
        expectValidationError(fn () => SaveProjectFileData::validateAndCreate(['name' => "notes\u{0007}.md", 'content' => 'x']), 'name');
    });

    it('refuses a project the run may only read, and one it can\'t reach', function (): void {
        $fixture = savingRunFixture();
        $stackWide = gatewayContainer($fixture, ContainerVisibility::Stack);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['project' => $stackWide['container']->public_id]))
            ->assertHasErrors(["This run may not save files in {$stackWide['container']->name}. It saves in its task's project, the project whose chat it answers in, or its routine's scope."]);
        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['project' => $hidden['container']->public_id]))
            ->assertHasErrors(["No container {$hidden['container']->public_id} is visible to this run."]);
    });

    it('proposes saving a file to any project the requester can see from a direct conversation, and refuses hidden ones', function (): void {
        Storage::fake();
        $fixture = agentGatewayFixture(['task_id' => null]);
        $invited = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        gatewayRunInDirectConversation($fixture);

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['project' => $invited['container']->public_id]))
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['project' => $hidden['container']->public_id]))
            ->assertHasErrors(["No container {$hidden['container']->public_id} is visible to this run."]);
    });

    it('gives no write rights through a deleted run task', function (): void {
        $fixture = savingRunFixture();
        $fixture['task']->delete();
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture))->assertHasErrors();
        expect($fixture['run']->fresh()->writableContainerIds())->toBe([]);
    });

    it('never gives a planning run the tool', function (): void {
        $fixture = savingRunFixture(['purpose' => 'plan']);

        $tools = app(IssueRunToken::class)->handle(AiRunAttempt::query()->where('run_id', $fixture['run']->id)->sole(), $fixture['run']->fresh())->tools;

        expect($tools)->not->toContain(GatewayTool::SaveProjectFile->value);
        expect(AiRun::factory()->make()->toolMode(GatewayTool::SaveProjectFile))->toBe(RoutinePermission::AskFirst);
    });
});

describe('the approval and the saved file', function (): void {
    it('shows the file only to its requester, and a neutral line to anyone else', function (): void {
        $fixture = savingRunFixture();
        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture))->assertOk();
        $fixture['requester']->update(['name' => 'Mia']);
        $approval = latestFileApproval()->load('requester');
        $other = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);

        $forRequester = app(BuildAgentApprovalData::class)->handle($approval, $fixture['requester'], null);
        $forOther = app(BuildAgentApprovalData::class)->handle($approval, $other, null);

        expect($forRequester->file)
            ->name->toBe('weekly-report.md')
            ->project_name->toBe($fixture['container']->name)
            ->preview->toContain('ships on Friday')
            ->truncated->toBeFalse()
            ->is_new_version->toBeFalse();
        expect($forOther->file)->toBeNull();
        expect($forOther->task_title)->toBeNull();
        expect($forOther->private_note)->toBe('Proposed saving a file for Mia');

        app(ApproveAgentAction::class)->handle($fixture['requester'], $approval);
        $decidedForOther = app(BuildAgentApprovalData::class)->handle($approval->refresh(), $other, $fixture['task']);
        expect($decidedForOther->result_message)->toBeNull();
        expect($decidedForOther->task)->toBeNull();
        expect(app(BuildAgentApprovalData::class)->handle($approval, $fixture['requester'], $fixture['task'])->result_message)->toContain('weekly-report.md');
    });

    it('carries only the start of a long file, and the whole of it to its requester only', function (): void {
        $fixture = savingRunFixture();
        $text = str_repeat("Line of the long report.\n", 1000);
        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture, ['content' => $text]))->assertOk();
        $approval = latestFileApproval()->load('requester');
        $other = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);

        $card = app(BuildAgentApprovalData::class)->handle($approval, $fixture['requester'], null)->file;

        expect($card->truncated)->toBeTrue();
        expect(strlen($card->preview))->toBe(ProposedFileData::PREVIEW_BYTES);
        expect($card->size)->toBe(strlen($text));
        expect(app(GetProposedFileText::class)->handle($approval)->content)->toBe($text);
        expect(Gate::forUser($fixture['requester'])->allows('viewProposedFile', $approval))->toBeTrue();
        expect(Gate::forUser($other)->allows('viewProposedFile', $approval))->toBeFalse();
    });

    it('lets the person it was saved for delete it, and not another member', function (): void {
        $fixture = savingRunFixture();
        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture))->assertOk();
        app(ApproveAgentAction::class)->handle($fixture['requester'], latestFileApproval());
        $file = ProjectFile::query()->sole();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($member);

        expect(Gate::forUser($fixture['requester'])->allows('delete', $file))->toBeTrue();
        expect(Gate::forUser($member)->allows('delete', $file))->toBeFalse();
    });

    it('is approved through the personal MCP\'s decide_approval', function (): void {
        $fixture = savingRunFixture();
        AgentGatewayServer::tool(SaveProjectFile::class, saveFileArguments($fixture))->assertOk();
        app()->forgetInstance(ToolAccess::class);

        PersonalServer::actingAs($fixture['requester'])->tool(DecideApproval::class, ['approval' => latestFileApproval()->public_id, 'decision' => 'approve'])
            ->assertOk()
            ->assertStructuredContentPath('status', AgentApprovalStatus::Approved->value);

        expect(ProjectFile::query()->count())->toBe(1);
    });
});
