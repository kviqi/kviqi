<?php

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Enums\ActivityKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentKind;
use App\Enums\ContainerType;
use App\Enums\ContainerVisibility;
use App\Enums\TaskPriority;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\AddTaskComment;
use App\Mcp\Tools\GetProject;
use App\Mcp\Tools\GetTask;
use App\Mcp\Tools\ListTasks;
use App\Mcp\Tools\Personal\AskAgentAboutTasks;
use App\Mcp\Tools\Personal\AssignTask;
use App\Mcp\Tools\Personal\BulkDeleteTasks;
use App\Mcp\Tools\Personal\BulkUpdateTasks;
use App\Mcp\Tools\Personal\ChangeTaskStatus;
use App\Mcp\Tools\Personal\ClearNotification;
use App\Mcp\Tools\Personal\CompleteTodo;
use App\Mcp\Tools\Personal\CreateAgent;
use App\Mcp\Tools\Personal\CreatePersonalityPreset;
use App\Mcp\Tools\Personal\CreateSkill;
use App\Mcp\Tools\Personal\CreateStatus;
use App\Mcp\Tools\Personal\CreateTask;
use App\Mcp\Tools\Personal\DecideApproval;
use App\Mcp\Tools\Personal\DeleteAgent;
use App\Mcp\Tools\Personal\DeletePersonalityPreset;
use App\Mcp\Tools\Personal\DeleteSkill;
use App\Mcp\Tools\Personal\DeleteStatus;
use App\Mcp\Tools\Personal\DeleteTask;
use App\Mcp\Tools\Personal\GetAgent;
use App\Mcp\Tools\Personal\GetSkill;
use App\Mcp\Tools\Personal\ListAgentLanes;
use App\Mcp\Tools\Personal\ListApprovals;
use App\Mcp\Tools\Personal\ListForYou;
use App\Mcp\Tools\Personal\ListMembers;
use App\Mcp\Tools\Personal\ListPersonalityPresets;
use App\Mcp\Tools\Personal\ListRuntimes;
use App\Mcp\Tools\Personal\ListSkills;
use App\Mcp\Tools\Personal\ListStatusSets;
use App\Mcp\Tools\Personal\MarkNotificationRead;
use App\Mcp\Tools\Personal\PostMessage;
use App\Mcp\Tools\Personal\RemindMeLater;
use App\Mcp\Tools\Personal\SetAgentLanes;
use App\Mcp\Tools\Personal\UpdateAgent;
use App\Mcp\Tools\Personal\UpdateContainer;
use App\Mcp\Tools\Personal\UpdatePersonalityPreset;
use App\Mcp\Tools\Personal\UpdateSkill;
use App\Mcp\Tools\Personal\UpdateStatus;
use App\Mcp\Tools\Personal\UpdateTask;
use App\Mcp\Tools\ReadProjectChat;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\PersonalityPreset;
use App\Models\ProjectNote;
use App\Models\Skill;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;

/**
 * A member of a stack, a task in a container they are invited to, and a task in an
 * invite-only container they are not in.
 *
 * @return array<string, mixed>
 */
function personalServerFixture(): array
{
    $fixture = taskFixture();
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->users()->attach($fixture['member']);
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Write the release notes']);

    $hidden = secondaryTaskContainerFixture($fixture['stack']);
    $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
    $fixture['hiddenTask'] = Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create();

    return $fixture;
}

describe('reaching records', function (): void {
    it('reads a task the person can see', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(GetTask::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertSee('Write the release notes');
    });

    it('answers "not visible" for a task in a container the person is not in', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(GetTask::class, ['task' => $fixture['hiddenTask']->public_id])
            ->assertHasErrors(['is visible to you']);
    });

    it('keeps a platform admin to their own stack', function (): void {
        $fixture = personalServerFixture();
        $platformAdmin = User::factory()->admin()->create(['stack_id' => taskFixture()['stack']->id]);

        PersonalServer::actingAs($platformAdmin)
            ->tool(GetTask::class, ['task' => $fixture['task']->public_id])
            ->assertHasErrors(['is visible to you']);
    });

    it('lists only tasks the person can see', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(ListTasks::class, [])
            ->assertOk()
            ->assertSee($fixture['task']->public_id)
            ->assertDontSee($fixture['hiddenTask']->public_id);
    });
});

describe('changing tasks', function (): void {
    it('creates a task in a container, and a subtask under a task', function (): void {
        $fixture = personalServerFixture();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(CreateTask::class, ['container' => $fixture['container']->public_id, 'title' => 'Ship it'])->assertOk();
        $server->tool(CreateTask::class, ['parent' => $fixture['task']->public_id, 'title' => 'Proofread'])->assertOk();

        expect(Task::query()->where('container_id', $fixture['container']->id)->where('title', 'Ship it')->exists())->toBeTrue()
            ->and(Task::query()->where('parent_task_id', $fixture['task']->id)->where('title', 'Proofread')->exists())->toBeTrue();
    });

    it('changes only the fields it is given', function (): void {
        $fixture = personalServerFixture();
        $fixture['task']->update(['description' => 'Keep me']);

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateTask::class, ['task' => $fixture['task']->public_id, 'title' => 'Write better notes'])
            ->assertOk();

        expect($fixture['task']->fresh())
            ->title->toBe('Write better notes')
            ->description->toBe('Keep me');
    });

    it('moves a task to another status', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status_key' => $fixture['done']->key])
            ->assertOk();

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['done']->id);
    });

    it('deletes a task, and says the tool is destructive', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(DeleteTask::class, ['task' => $fixture['task']->public_id])
            ->assertOk();

        expect(Task::query()->whereKey($fixture['task']->id)->exists())->toBeFalse()
            ->and(app(DeleteTask::class)->toArray()['annotations'])->toMatchArray(['destructiveHint' => true]);
    });

    it('does not delete a task the person cannot see', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(DeleteTask::class, ['task' => $fixture['hiddenTask']->public_id])
            ->assertHasErrors(['is visible to you']);

        expect(Task::query()->whereKey($fixture['hiddenTask']->id)->exists())->toBeTrue();
    });

    it('comments on any task the person can see, as themselves', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Looks good'])
            ->assertOk();

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->value('user_id'))->toBe($fixture['member']->id);
    });

    it('assigns the person\'s agent to several tasks at once by its id', function (): void {
        $fixture = personalServerFixture();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(BulkUpdateTasks::class, [
                'container' => $fixture['container']->public_id,
                'tasks' => [$fixture['task']->public_id, $second->public_id],
                'change' => 'assignees',
                'add_agent_ids' => [$agent->public_id],
            ])
            ->assertOk()
            ->assertSee('"changed":2');

        expect($fixture['task']->fresh()->assignees()->pluck('users.id')->all())->toBe([$agent->user_id])
            ->and($second->fresh()->assignees()->pluck('users.id')->all())->toBe([$agent->user_id]);
    });

    it('clears a field on several tasks when it is given as null', function (): void {
        $fixture = personalServerFixture();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->withPriority(TaskPriority::High)->create();
        $fixture['task']->update(['priority' => TaskPriority::Low]);

        PersonalServer::actingAs($fixture['member'])
            ->tool(BulkUpdateTasks::class, [
                'container' => $fixture['container']->public_id,
                'tasks' => [$fixture['task']->public_id, $second->public_id],
                'change' => 'priority',
                'priority' => null,
            ])
            ->assertOk();

        expect($fixture['task']->fresh()->priority)->toBeNull()
            ->and($second->fresh()->priority)->toBeNull();
    });

    it('deletes several tasks at once, none when one cannot be seen, and says the tool is destructive', function (): void {
        $fixture = personalServerFixture();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(BulkDeleteTasks::class, [
            'container' => $fixture['container']->public_id,
            'tasks' => [$fixture['task']->public_id, $fixture['hiddenTask']->public_id],
        ])->assertHasErrors();

        expect(Task::query()->whereKey([$fixture['task']->id, $fixture['hiddenTask']->id])->count())->toBe(2);

        $server->tool(BulkDeleteTasks::class, [
            'container' => $fixture['container']->public_id,
            'tasks' => [$fixture['task']->public_id, $second->public_id],
        ])->assertOk();

        expect(Task::query()->whereKey([$fixture['task']->id, $second->id])->exists())->toBeFalse()
            ->and(app(BulkDeleteTasks::class)->toArray()['annotations'])->toMatchArray(['destructiveHint' => true]);
    });
});

describe('changing containers', function (): void {
    it('sets whether done tasks show by default, and changes nothing else', function (): void {
        $fixture = personalServerFixture();
        $container = $fixture['container'];
        $container->update([
            'description' => 'Keep me',
            'visibility' => ContainerVisibility::Invited,
            'show_description' => true,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-31',
        ]);
        $before = $container->fresh()->attributesToArray();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(UpdateContainer::class, ['container' => $container->public_id, 'show_done_by_default' => true])
            ->assertOk()
            ->assertSee('"show_done_by_default":true');

        $after = $container->fresh()->attributesToArray();
        unset($before['updated_at'], $after['updated_at']);

        expect($after)->toBe([...$before, 'show_done_by_default' => true])
            ->and($container->users()->pluck('users.id')->all())->toBe([$fixture['member']->id]);

        $server->tool(UpdateContainer::class, ['container' => $container->public_id, 'show_done_by_default' => false])->assertOk();

        expect($container->fresh()->show_done_by_default)->toBeFalse();
    });

    it('needs the setting to be given', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateContainer::class, ['container' => $fixture['container']->public_id])
            ->assertHasErrors();
    });

    it('does not reach a container in another stack', function (): void {
        $fixture = personalServerFixture();
        $other = taskFixture()['container'];

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateContainer::class, ['container' => $other->public_id, 'show_done_by_default' => true])
            ->assertHasErrors(['is visible to you']);

        expect($other->fresh()->show_done_by_default)->toBeFalse();
    });

    it('refuses a guest, even in a container they are in', function (): void {
        $fixture = personalServerFixture();
        $guest = User::factory()->guest()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($guest);

        PersonalServer::actingAs($guest)
            ->tool(UpdateContainer::class, ['container' => $fixture['container']->public_id, 'show_done_by_default' => true])
            ->assertHasErrors();

        expect($fixture['container']->fresh()->show_done_by_default)->toBeFalse();
    });
});

describe('assigning agents', function (): void {
    it('assigns one of the person\'s agents by its id', function (): void {
        $fixture = personalServerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(AssignTask::class, ['task' => $fixture['task']->public_id, 'agent_ids' => [$agent->public_id]])
            ->assertOk();

        expect($fixture['task']->fresh()->assignees()->pluck('users.id')->all())->toBe([$agent->user_id]);
    });

    it('refuses someone else\'s agent', function (): void {
        $fixture = personalServerFixture();
        $othersAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(AssignTask::class, ['task' => $fixture['task']->public_id, 'agent_ids' => [$othersAgent->public_id]])
            ->assertHasErrors(['You can only assign active agents that are yours or shared.']);
    });
});

describe('messages, todos and approvals', function (): void {
    it('starts a direct message with another person by email', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(PostMessage::class, ['to_email' => $fixture['user']->email, 'body' => 'Got a minute?'])
            ->assertOk()
            ->assertSee('Got a minute?');

        expect(Conversation::query()->withParticipant($fixture['member'])->withParticipant($fixture['user'])->exists())->toBeTrue();
    });

    it('starts a direct message with one of the person\'s own agents by its id', function (): void {
        $fixture = personalServerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(PostMessage::class, ['to_agent' => $agent->public_id, 'body' => 'Look at the login bug'])
            ->assertOk()
            ->assertSee('Look at the login bug');

        expect(Conversation::query()->where('pair_key', Conversation::pairKey($fixture['member'], $agent->user))->exists())->toBeTrue();
    });

    it('refuses to message someone else\'s agent directly', function (): void {
        $fixture = personalServerFixture();
        $othersAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(PostMessage::class, ['to_agent' => $othersAgent->public_id, 'body' => 'Hi'])
            ->assertHasErrors(['You can message only your own agents and shared agents.']);

        expect(Conversation::query()->where('pair_key', Conversation::pairKey($fixture['member'], $othersAgent->user))->exists())->toBeFalse();
    });

    it('asks one of the person\'s agents about tasks and a container in a new chat', function (): void {
        $fixture = personalServerFixture();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(AskAgentAboutTasks::class, [
                'agent' => $agent->public_id,
                'tasks' => [$fixture['task']->public_id],
                'containers' => [$fixture['container']->public_id],
                'body' => 'Which of these first?',
            ])
            ->assertOk()
            ->assertStructuredContentPath('kind', 'chat')
            ->assertStructuredContentPath('title', '2 tasks in '.$fixture['container']->name);

        $chat = Conversation::query()->where('created_by', $fixture['member']->id)->sole();
        expect($chat->attachedTasks()->pluck('tasks.id')->all())->toEqualCanonicalizing([$fixture['task']->id, $second->id]);
        expect($chat->messages()->sole()->body)->toBe('Which of these first?');
    });

    it('does not ask about a task the person cannot see, nor through someone else\'s agent', function (): void {
        $fixture = personalServerFixture();
        $ownAgent = AiAgent::factory()->ownedBy($fixture['member'])->create();
        $othersAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(AskAgentAboutTasks::class, ['agent' => $ownAgent->public_id, 'tasks' => [$fixture['hiddenTask']->public_id], 'body' => 'Hi'])
            ->assertHasErrors(['One or more tasks are not visible to you.']);
        PersonalServer::actingAs($fixture['member'])
            ->tool(AskAgentAboutTasks::class, ['agent' => $othersAgent->public_id, 'tasks' => [$fixture['task']->public_id], 'body' => 'Hi'])
            ->assertHasErrors(['The selected agent is not available.']);

        expect(Conversation::query()->where('created_by', $fixture['member']->id)->exists())->toBeFalse();
    });

    it('does not complete someone else\'s todo', function (): void {
        $fixture = personalServerFixture();
        $todo = Todo::factory()->create(['user_id' => $fixture['user']->id]);

        PersonalServer::actingAs($fixture['member'])
            ->tool(CompleteTodo::class, ['todo' => $todo->public_id])
            ->assertHasErrors();

        expect($todo->fresh()->completed_at)->toBeNull();
    });

    it('lists the inbox and clears a row, but not someone else\'s', function (): void {
        $fixture = personalServerFixture();
        app(NotifyActivity::class)->handle([$fixture['user']], $fixture['member'], ActivityKind::Mentioned, $fixture['task'], 'Mia tagged you');
        $line = $fixture['user']->notifications()->sole();

        PersonalServer::actingAs($fixture['user'])
            ->tool(ListForYou::class, ['view' => 'inbox'])
            ->assertOk()
            ->assertSee('Mia tagged you');

        PersonalServer::actingAs($fixture['member'])
            ->tool(ClearNotification::class, ['notification' => $line->id])
            ->assertHasErrors();

        PersonalServer::actingAs($fixture['user'])
            ->tool(ClearNotification::class, ['notification' => $line->id])
            ->assertOk();

        expect($line->fresh()->archived_at)->not->toBeNull();
    });

    it('marks a row read or new and puts it off until later, but not someone else\'s', function (): void {
        $fixture = personalServerFixture();
        app(NotifyActivity::class)->handle([$fixture['user']], $fixture['member'], ActivityKind::Mentioned, $fixture['task'], 'Mia tagged you');
        $line = $fixture['user']->notifications()->sole();
        $tomorrow = now()->addDay()->toIso8601String();

        PersonalServer::actingAs($fixture['member'])
            ->tool(RemindMeLater::class, ['notification' => $line->id, 'remind_at' => $tomorrow])
            ->assertHasErrors();

        PersonalServer::actingAs($fixture['user'])
            ->tool(MarkNotificationRead::class, ['notification' => $line->id])
            ->assertOk();

        expect($line->fresh()->read_at)->not->toBeNull();

        PersonalServer::actingAs($fixture['user'])
            ->tool(MarkNotificationRead::class, ['notification' => $line->id, 'read' => false])
            ->assertOk();

        expect($line->fresh()->read_at)->toBeNull();

        PersonalServer::actingAs($fixture['user'])
            ->tool(RemindMeLater::class, ['notification' => $line->id, 'remind_at' => now()->subHour()->toIso8601String()])
            ->assertHasErrors();

        PersonalServer::actingAs($fixture['user'])
            ->tool(RemindMeLater::class, ['notification' => $line->id, 'remind_at' => $tomorrow])
            ->assertOk();

        expect($line->fresh()->remind_at)->not->toBeNull();
    });

    it('lists and approves what the person\'s agent proposed', function (): void {
        $fixture = agentTaskFixture();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['owner']->id,
            'task_id' => $fixture['task']->id,
        ]);
        $approval = AiApproval::factory()->forRun($run)->createSubtasks($fixture['task'], ['Draft'])->create();
        $server = PersonalServer::actingAs($fixture['owner']);

        $server->tool(ListApprovals::class, [])->assertOk()->assertSee($approval->public_id);
        $server->tool(DecideApproval::class, ['approval' => $approval->public_id, 'decision' => 'approve'])->assertOk();

        expect($approval->fresh()->status)->toBe(AgentApprovalStatus::Approved)
            ->and(Task::query()->where('parent_task_id', $fixture['task']->id)->where('title', 'Draft')->exists())->toBeTrue();
    });
});

describe('admin tools', function (): void {
    it('are listed only for stack admins', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])->tool(ListMembers::class, [])->assertNotRegistered();
        PersonalServer::actingAs($fixture['user'])->tool(ListMembers::class, [])->assertOk()->assertSee($fixture['member']->email);
    });

    it('let a stack admin set and read how an agent works a board, and are not listed for members', function (): void {
        $fixture = personalServerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create(['name' => 'Rune']);
        $lanes = ['container' => $fixture['container']->public_id, 'agent' => $agent->public_id, 'listen_lane' => $fixture['open']->key, 'only_when_assigned' => true];

        PersonalServer::actingAs($fixture['member'])->tool(SetAgentLanes::class, $lanes)->assertNotRegistered();
        PersonalServer::actingAs($fixture['user'])->tool(SetAgentLanes::class, $lanes)->assertOk();

        PersonalServer::actingAs($fixture['user'])
            ->tool(ListAgentLanes::class, ['container' => $fixture['container']->public_id])
            ->assertOk()
            ->assertSee(['Rune', $fixture['open']->key, '"only_when_assigned":true']);
    });
});

describe('skills', function (): void {
    it('adds a workspace skill from a SKILL.md, lists it, reads it and changes one field', function (): void {
        $fixture = personalServerFixture();
        $member = PersonalServer::actingAs($fixture['member']);

        $member->tool(CreateSkill::class, ['skill_md' => "---\nname: release-notes\ndescription: Use for release notes.\n---\nList what changed.\n"])
            ->assertOk()
            ->assertSee(['release-notes', '"level":"workspace"']);
        $skill = Skill::query()->where('stack_id', $fixture['stack']->id)->sole();

        $member->tool(ListSkills::class, [])->assertOk()->assertSee(['release-notes', 'Use for release notes.']);
        $member->tool(GetSkill::class, ['skill' => $skill->public_id])->assertOk()->assertSee('List what changed.');
        $member->tool(UpdateSkill::class, ['skill' => $skill->public_id, 'description' => 'Use on release day.'])->assertOk();

        expect($skill->fresh()->only(['name', 'description', 'instructions']))
            ->toBe(['name' => 'release-notes', 'description' => 'Use on release day.', 'instructions' => 'List what changed.']);
    });

    it('adds a project\'s and an agent\'s own skills, but not both at once', function (): void {
        $fixture = personalServerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();
        $fields = ['name' => 'triage', 'description' => 'Use for bugs.', 'instructions' => 'Sort them.'];
        $member = PersonalServer::actingAs($fixture['member']);

        $member->tool(CreateSkill::class, ['project' => $fixture['container']->public_id, ...$fields])->assertOk()->assertSee('"level":"project"');
        $member->tool(CreateSkill::class, ['agent' => $agent->public_id, ...$fields])->assertOk()->assertSee('"level":"agent"');
        $member->tool(CreateSkill::class, ['project' => $fixture['container']->public_id, 'agent' => $agent->public_id, ...$fields])
            ->assertHasErrors(['not both']);
        $member->tool(ListSkills::class, ['agent' => $agent->public_id])->assertOk()->assertSee('triage');
    });

    it('lets only its maker or an admin change or delete a workspace skill, and hides a hidden project\'s', function (): void {
        $fixture = personalServerFixture();
        $other = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $skill = Skill::factory()->create(['stack_id' => $fixture['stack']->id, 'created_by' => $fixture['member']->id]);

        PersonalServer::actingAs($other)->tool(DeleteSkill::class, ['skill' => $skill->public_id])->assertHasErrors();
        PersonalServer::actingAs($other)
            ->tool(ListSkills::class, ['project' => $fixture['hiddenTask']->container->public_id])
            ->assertHasErrors(['is visible to you']);
        PersonalServer::actingAs($fixture['user'])->tool(DeleteSkill::class, ['skill' => $skill->public_id])->assertOk();

        expect(Skill::query()->whereKey($skill->id)->exists())->toBeFalse();
    });
});

describe('project status', function (): void {
    it('gives a project\'s progress, notice board, channel and latest tasks in one read', function (): void {
        $fixture = personalServerFixture();
        $fixture['container']->update(['type' => ContainerType::Project]);
        ProjectNote::factory()->create(['container_id' => $fixture['container']->id, 'user_id' => $fixture['user']->id, 'body' => 'Be in the office on Mondays']);
        Conversation::factory()->channel($fixture['member'])->create(['container_id' => $fixture['container']->id, 'title' => 'launch-team']);

        PersonalServer::actingAs($fixture['member'])
            ->tool(GetProject::class, ['project' => $fixture['container']->public_id])
            ->assertOk()
            ->assertSee(['needs_attention', 'Be in the office on Mondays', 'launch-team', 'Write the release notes']);
    });

    it('answers "not visible" for a project the person is not in', function (): void {
        $fixture = personalServerFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(GetProject::class, ['project' => $fixture['hiddenTask']->container->public_id])
            ->assertHasErrors(['is visible to you']);
    });

    it('reads the project\'s channel for someone in it, and refuses someone who is not', function (): void {
        $fixture = personalServerFixture();
        $fixture['container']->update(['type' => ContainerType::Project]);
        $channel = Conversation::factory()->channel($fixture['user'])->create(['container_id' => $fixture['container']->id]);
        ConversationMessage::factory()->from($fixture['user'], $channel)->create(['body' => 'The release slips a week']);

        PersonalServer::actingAs($fixture['user'])
            ->tool(ReadProjectChat::class, ['project' => $fixture['container']->public_id])
            ->assertOk()
            ->assertSee('The release slips a week');
        PersonalServer::actingAs($fixture['member'])
            ->tool(ReadProjectChat::class, ['project' => $fixture['container']->public_id])
            ->assertHasErrors(['is not in']);
    });
});

describe('status sets', function (): void {
    it('adds a status to a project\'s set, renames it and deletes it', function (): void {
        $fixture = personalServerFixture();
        $set = $fixture['set']->key;

        PersonalServer::actingAs($fixture['member'])
            ->tool(ListStatusSets::class, [])
            ->assertOk()
            ->assertSee([$set, $fixture['open']->key, $fixture['container']->public_id]);

        PersonalServer::actingAs($fixture['member'])
            ->tool(CreateStatus::class, ['status_set' => $set, 'name' => 'Deployed but not tested', 'type' => 'closed'])
            ->assertOk()
            ->assertSee('DEPLOYED BUT NOT TESTED');
        $status = $fixture['set']->statuses()->where('name', 'DEPLOYED BUT NOT TESTED')->sole();
        expect($status->type->value)->toBe('closed');

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateStatus::class, ['status_set' => $set, 'status' => $status->key, 'name' => 'Not tested yet'])
            ->assertOk();
        expect($status->fresh()->name)->toBe('NOT TESTED YET')
            ->and($status->fresh()->type->value)->toBe('closed');

        PersonalServer::actingAs($fixture['member'])
            ->tool(DeleteStatus::class, ['status_set' => $set, 'status' => $status->key])
            ->assertOk();
        expect($status->fresh())->toBeNull();
    });

    it('finds a status by its key within the set it is given, not another set\'s', function (): void {
        $fixture = personalServerFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $other['done']->update(['key' => $fixture['done']->key]);

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateStatus::class, ['status_set' => $other['set']->key, 'status' => $fixture['done']->key, 'color' => '#000000'])
            ->assertOk();

        expect($other['done']->fresh()->color)->toBe('#000000')
            ->and($fixture['done']->fresh()->color)->not->toBe('#000000');
    });

    it('does not reach another stack\'s status set', function (): void {
        $fixture = personalServerFixture();
        $elsewhere = taskFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(CreateStatus::class, ['status_set' => $elsewhere['set']->key, 'name' => 'Sneaky'])
            ->assertHasErrors();

        expect($elsewhere['set']->statuses()->count())->toBe(2);
    });
});

describe('agents', function (): void {
    it('adds an agent on the person\'s own machine, reads it, changes one field and deletes it', function (): void {
        $fixture = personalServerFixture();
        $runtime = AiRuntime::factory()->ownedBy($fixture['member'])->create();
        $member = PersonalServer::actingAs($fixture['member']);

        $member->tool(ListRuntimes::class, [])->assertOk()->assertSee($runtime->public_id);
        $member->tool(CreateAgent::class, ['name' => 'Sigrid SEO', 'kind' => 'general', 'runtime' => $runtime->public_id, 'tool' => 'pretend', 'instructions' => 'Audit for search.'])
            ->assertOk()
            ->assertSee(['Sigrid SEO', '"kind":"general"']);
        $agent = AiAgent::query()->where('name', 'Sigrid SEO')->sole();

        $member->tool(GetAgent::class, ['agent' => $agent->public_id])->assertOk()->assertSee(['Audit for search.', '"skills"']);
        $member->tool(UpdateAgent::class, ['agent' => $agent->public_id, 'active' => false])->assertOk();

        expect($agent->fresh()->only(['name', 'kind', 'active', 'instructions', 'owner_user_id']))
            ->toBe(['name' => 'Sigrid SEO', 'kind' => AgentKind::General, 'active' => false, 'instructions' => 'Audit for search.', 'owner_user_id' => $fixture['member']->id]);

        $member->tool(DeleteAgent::class, ['agent' => $agent->public_id])->assertOk();
        expect($agent->fresh()->trashed())->toBeTrue();
    });

    it('does not change or delete someone else\'s own agent', function (): void {
        $fixture = personalServerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create(['name' => 'Rune']);
        $member = PersonalServer::actingAs($fixture['member']);

        $member->tool(UpdateAgent::class, ['agent' => $agent->public_id, 'name' => 'Sneaky'])->assertHasErrors();
        $member->tool(DeleteAgent::class, ['agent' => $agent->public_id])->assertHasErrors();

        expect($agent->fresh()->name)->toBe('Rune');
    });

    it('lets a stack admin manage the workspace\'s personality presets, which members can read', function (): void {
        $fixture = personalServerFixture();
        $admin = fn () => PersonalServer::actingAs($fixture['user']);
        $fields = ['name' => 'Terse', 'instructions' => 'Answer in one line.'];

        PersonalServer::actingAs($fixture['member'])->tool(CreatePersonalityPreset::class, $fields)->assertNotRegistered();
        $admin()->tool(CreatePersonalityPreset::class, $fields)->assertOk()->assertSee('Terse');
        $preset = PersonalityPreset::query()->where('stack_id', $fixture['stack']->id)->sole();

        $admin()->tool(UpdatePersonalityPreset::class, ['preset' => $preset->public_id, 'name' => 'Very terse'])->assertOk();
        expect($preset->fresh()->only(['name', 'instructions']))->toBe(['name' => 'Very terse', 'instructions' => 'Answer in one line.']);

        PersonalServer::actingAs($fixture['member'])->tool(ListPersonalityPresets::class, [])->assertOk()->assertSee('Very terse');

        $admin()->tool(DeletePersonalityPreset::class, ['preset' => $preset->public_id])->assertOk();
        expect($preset->fresh())->toBeNull();
    });
});
