<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\Helpers\CanonicalAgentAction;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\AgentFollowUp\Data\ScheduleAgentFollowUpData;
use App\Actions\AgentFollowUp\ScheduleAgentFollowUp;
use App\Actions\Conversation\SendAgentMessage;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentFollowUpStatus;
use App\Enums\ContainerType;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationMessageKind;
use App\Enums\GatewayTool;
use App\Enums\ProjectFileStatus;
use App\Enums\RoutinePermission;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\AddTaskComment;
use App\Mcp\Tools\ChangeTaskStatus;
use App\Mcp\Tools\GetContainer;
use App\Mcp\Tools\GetProject;
use App\Mcp\Tools\GetProjectFile;
use App\Mcp\Tools\GetTask;
use App\Mcp\Tools\ListContainers;
use App\Mcp\Tools\ListProjectFiles;
use App\Mcp\Tools\ListSubtasks;
use App\Mcp\Tools\ListTags;
use App\Mcp\Tools\ListTaskComments;
use App\Mcp\Tools\ListTasks;
use App\Mcp\Tools\ProposeSubtasks;
use App\Mcp\Tools\ProposeTaskChanges;
use App\Mcp\Tools\ProposeTasks;
use App\Mcp\Tools\ReadConversation;
use App\Mcp\Tools\ReadProjectFile;
use App\Mcp\Tools\ScheduleFollowUp;
use App\Mcp\Tools\SearchProjectFiles;
use App\Mcp\Tools\SearchWorkspace;
use App\Mcp\Tools\SendMessage;
use App\Models\AiApproval;
use App\Models\AiFollowUp;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Stack;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentMention;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<string, mixed>  $container  a fixture with `container` and `open`
 * @param  array<string, mixed>  $attributes
 */
function gatewayTaskIn(array $container, array $attributes = []): Task
{
    return Task::factory()->for($container['container'])->for($container['open'], 'status')->create($attributes);
}

/**
 * @param  array<string, mixed>  $container  a fixture with `container` and `open`
 */
function placeGatewayTask(Task $task, array $container): void
{
    TaskContainerPlacement::factory()->create([
        'task_id' => $task->id,
        'container_id' => $container['container']->id,
        'status_id' => $container['open']->id,
    ]);
}

/**
 * The arguments that point a reading tool at this task, or at its container. The
 * agent is signed in, so its stack scope is lifted to name another stack's container.
 *
 * @return array<string, string>
 */
function gatewayToolTarget(string $argument, Task $task): array
{
    return [$argument => $argument === 'container'
        ? $task->container()->withoutGlobalScope('stack')->value('public_id')
        : $task->public_id];
}

dataset('reading tools', [
    'get_task' => [GetTask::class, 'task'],
    'list_subtasks' => [ListSubtasks::class, 'task'],
    'list_task_comments' => [ListTaskComments::class, 'task'],
    'get_container' => [GetContainer::class, 'container'],
]);

describe('reading tools', function (): void {
    it('returns the run\'s task', function (): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $fixture['task']->public_id)
            ->assertStructuredContentPath('title', 'Pick a database');
    });

    it('returns a sibling task in the run\'s invited container', function (): void {
        $fixture = agentGatewayFixture();
        $sibling = gatewayTaskIn($fixture);

        AgentGatewayServer::tool(GetTask::class, ['task' => $sibling->public_id])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $sibling->public_id);
    });

    it('lists the subtasks of the run\'s task', function (): void {
        $fixture = agentGatewayFixture();
        $subtask = gatewayTaskIn($fixture, ['parent_task_id' => $fixture['task']->id]);

        AgentGatewayServer::tool(ListSubtasks::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('subtasks.*.public_id', [$subtask->public_id]);
    });

    it('lists the comments on the run\'s task', function (): void {
        $fixture = agentGatewayFixture();
        $comment = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['requester']->id]);

        AgentGatewayServer::tool(ListTaskComments::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('comments.*.public_id', [$comment->public_id]);
    });

    it('returns the run\'s container', function (): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(GetContainer::class, ['container' => $fixture['container']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $fixture['container']->public_id);
    });

    it('reaches a stack-wide container and its tasks', function (string $tool, string $argument): void {
        $fixture = agentGatewayFixture();
        $task = gatewayTaskIn(gatewayContainer($fixture, ContainerVisibility::Stack));

        AgentGatewayServer::tool($tool, gatewayToolTarget($argument, $task))->assertOk();
    })->with('reading tools');

    it('refuses a task in another stack without revealing it', function (string $tool, string $argument): void {
        agentGatewayFixture();
        $elsewhere = taskFixture();
        $task = gatewayTaskIn($elsewhere, ['title' => 'Another stack secret']);

        AgentGatewayServer::tool($tool, gatewayToolTarget($argument, $task))
            ->assertHasErrors(['is visible to this run'])
            ->assertDontSee(['Another stack secret', $elsewhere['container']->name]);
    })->with('reading tools');

    it('refuses a task in a container the requester cannot see without revealing it', function (string $tool, string $argument): void {
        $fixture = agentGatewayFixture();
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $task = gatewayTaskIn($hidden, ['title' => 'Private container secret']);

        AgentGatewayServer::tool($tool, gatewayToolTarget($argument, $task))
            ->assertHasErrors(['is visible to this run'])
            ->assertDontSee(['Private container secret', $hidden['container']->name]);
    })->with('reading tools');

    it('refuses a task in another invited container of the requester without revealing it', function (string $tool, string $argument): void {
        $fixture = agentGatewayFixture();
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $task = gatewayTaskIn($other, ['title' => 'Other project secret']);

        AgentGatewayServer::tool($tool, gatewayToolTarget($argument, $task))
            ->assertHasErrors(['is visible to this run'])
            ->assertDontSee(['Other project secret', $other['container']->name]);
    })->with('reading tools');

    it('reaches another invited container of the requester once the run\'s task is placed in it', function (string $tool, string $argument): void {
        $fixture = agentGatewayFixture();
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $task = gatewayTaskIn($other);
        placeGatewayTask($fixture['task'], $other);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool($tool, gatewayToolTarget($argument, $task))->assertOk();
    })->with('reading tools');

    it('lets a run with no task reach stack-wide containers', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $stackWide = gatewayContainer($fixture, ContainerVisibility::Stack);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $stackWide['container']->public_id])->assertOk();
    });

    it('refuses a run with no task the requester\'s invited containers', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $fixture['container']->public_id])
            ->assertHasErrors(['is visible to this run']);
    });

    it('reaches the project whose channel the run answers in', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $channel = Conversation::factory()->channel($fixture['requester'])->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $fixture['container']->id,
        ]);
        $fixture['run']->update(['conversation_id' => $channel->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $fixture['container']->public_id])->assertOk();
    });

    it('reaches the project of the run\'s Ask chat, and reads its status', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $chat = Conversation::factory()->chat($fixture['requester'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        $fixture['run']->update(['conversation_id' => $chat->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(GetProject::class, ['project' => $fixture['container']->public_id])
            ->assertOk()
            ->assertSee('needs_attention');
    });

    it('refuses the project of the run\'s channel when the requester cannot see it', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $channel = Conversation::factory()->channel($fixture['requester'])->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => $hidden['container']->id,
        ]);
        $fixture['run']->update(['conversation_id' => $channel->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $hidden['container']->public_id])
            ->assertHasErrors(['is visible to this run']);
    });

    it('lists only the subtasks in the run\'s containers', function (): void {
        $fixture = agentGatewayFixture();
        $inRunContainer = gatewayTaskIn($fixture, ['parent_task_id' => $fixture['task']->id]);
        gatewayTaskIn(gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true), ['parent_task_id' => $fixture['task']->id]);

        AgentGatewayServer::tool(ListSubtasks::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('subtasks.*.public_id', [$inRunContainer->public_id]);
    });

    it('shows only the placements and tags of the run\'s containers on a task', function (): void {
        $fixture = agentGatewayFixture();
        $stackWide = gatewayContainer($fixture, ContainerVisibility::Stack);
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $sibling = gatewayTaskIn($fixture);
        placeGatewayTask($sibling, $stackWide);
        placeGatewayTask($sibling, $other);
        $shownTag = Tag::factory()->create(['container_id' => $fixture['container']->id]);
        $sibling->tags()->attach([$shownTag->id, Tag::factory()->create(['container_id' => $other['container']->id])->id]);

        AgentGatewayServer::tool(GetTask::class, ['task' => $sibling->public_id])
            ->assertOk()
            ->assertStructuredContentPath('secondary_placements.*.container.public_id', [$stackWide['container']->public_id])
            ->assertStructuredContentPath('tags.*.public_id', [$shownTag->public_id])
            ->assertDontSee($other['container']->name);
    });
});

/**
 * A task that lives in an invited container of the requester the run cannot reach,
 * under a parent there too, and is placed into the run's container.
 *
 * @param  array<string, mixed>  $fixture
 * @return array{private: array<string, mixed>, parent: Task, task: Task}
 */
function placedFromPrivateContainer(array $fixture, string $title = 'Placed task'): array
{
    $private = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
    $private['container']->update(['name' => 'Private project name']);
    $parent = gatewayTaskIn($private, ['title' => 'Private parent title']);
    $task = gatewayTaskIn($private, ['title' => $title, 'parent_task_id' => $parent->id]);
    placeGatewayTask($task, $fixture);

    return ['private' => $private, 'parent' => $parent, 'task' => $task];
}

describe('payloads limited to the run\'s containers', function (): void {
    it('shows the run\'s own task under its container', function (): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('main_container.public_id', $fixture['container']->public_id);
    });

    it('hides the main container and parent of a placed task outside the run\'s containers', function (): void {
        $fixture = agentGatewayFixture();
        $placed = placedFromPrivateContainer($fixture);

        AgentGatewayServer::tool(GetTask::class, ['task' => $placed['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $placed['task']->public_id)
            ->assertStructuredContentPath('main_container', null)
            ->assertStructuredContentPath('parent', null)
            ->assertDontSee(['Private project name', 'Private parent title', $placed['private']['container']->public_id, $placed['parent']->public_id]);
    });

    it('hides the main container of a listed subtask outside the run\'s containers', function (): void {
        $fixture = agentGatewayFixture();
        $placed = placedFromPrivateContainer($fixture);
        $subtask = gatewayTaskIn($placed['private'], ['parent_task_id' => $placed['task']->id]);
        placeGatewayTask($subtask, $fixture);

        AgentGatewayServer::tool(ListSubtasks::class, ['task' => $placed['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('subtasks.*.public_id', [$subtask->public_id])
            ->assertStructuredContentPath('subtasks.0.main_container', null)
            ->assertStructuredContentPath('subtasks.0.parent.public_id', $placed['task']->public_id)
            ->assertDontSee(['Private project name', $placed['private']['container']->public_id]);
    });

    it('names only the run\'s container in search hits for a placed task and its comments', function (): void {
        config(['scout.driver' => 'collection']);
        $word = 'gw'.uniqid();
        $fixture = agentGatewayFixture();
        $placed = placedFromPrivateContainer($fixture, "{$word} placed task");
        $comment = TaskComment::factory()->create(['task_id' => $placed['task']->id, 'user_id' => $fixture['requester']->id, 'body' => "{$word} placed comment"]);

        AgentGatewayServer::tool(SearchWorkspace::class, ['query' => $word])
            ->assertOk()
            ->assertStructuredContentPath('tasks.*.public_id', [$placed['task']->public_id])
            ->assertStructuredContentPath('tasks.0.subtitle', $fixture['container']->name)
            ->assertStructuredContentPath('tasks.0.container_public_id', $fixture['container']->public_id)
            ->assertStructuredContentPath('comments.*.public_id', [$comment->public_id])
            ->assertStructuredContentPath('comments.0.container_public_id', $fixture['container']->public_id)
            ->assertDontSee(['Private project name', $placed['private']['container']->public_id]);
    });
});

describe('the requester behind a run', function (): void {
    it('refuses tools once the requester is gone', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['run']->update(['requested_by' => null]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['task']->public_id])
            ->assertHasErrors(['can no longer see this workspace']);
    });

    it('refuses tools once the requester has moved to another stack', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['requester']->update(['stack_id' => Stack::factory()->create()->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['task']->public_id])
            ->assertHasErrors(['can no longer see this workspace']);
    });

    it('keeps a platform admin requester\'s run inside the run\'s stack', function (): void {
        config(['scout.driver' => 'collection']);
        $word = 'gw'.uniqid();
        $fixture = agentGatewayFixture();
        $fixture['requester']->forceFill(['is_admin' => true])->save();
        actForGatewayRun($fixture);
        $ownStack = gatewayTaskIn($fixture, ['title' => "{$word} own stack task"]);
        $elsewhere = taskFixture();
        $elsewhere['container']->update(['visibility' => ContainerVisibility::Stack]);
        gatewayTaskIn($elsewhere, ['title' => "{$word} other stack task"]);

        AgentGatewayServer::tool(SearchWorkspace::class, ['query' => $word])
            ->assertOk()
            ->assertStructuredContentPath('tasks.*.public_id', [$ownStack->public_id]);
    });
});

describe('search_workspace', function (): void {
    it('returns only what the run may reach', function (): void {
        config(['scout.driver' => 'collection']);
        $word = 'gw'.uniqid();
        $fixture = agentGatewayFixture();
        $fixture['container']->update(['name' => "{$word} run container"]);
        $visible = gatewayTaskIn($fixture, ['title' => "{$word} visible task"]);
        $visibleComment = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['requester']->id, 'body' => "{$word} visible comment"]);
        $stackWide = gatewayContainer($fixture, ContainerVisibility::Stack);
        $stackWide['container']->update(['name' => "{$word} stack-wide container"]);
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $other['container']->update(['name' => "{$word} other project"]);
        $otherTask = gatewayTaskIn($other, ['title' => "{$word} other project task"]);
        TaskComment::factory()->create(['task_id' => $otherTask->id, 'user_id' => $fixture['requester']->id, 'body' => "{$word} other project comment"]);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $hidden['container']->update(['name' => "{$word} hidden container"]);
        gatewayTaskIn($hidden, ['title' => "{$word} hidden task"]);
        $elsewhere = taskFixture();
        $elsewhere['container']->update(['name' => "{$word} other stack container"]);
        gatewayTaskIn($elsewhere, ['title' => "{$word} other stack task"]);

        AgentGatewayServer::tool(SearchWorkspace::class, ['query' => $word])
            ->assertOk()
            ->assertStructuredContentPath('tasks.*.public_id', [$visible->public_id])
            ->assertStructuredContentPathCanonicalizing('containers.*.public_id', [$fixture['container']->public_id, $stackWide['container']->public_id])
            ->assertStructuredContentPath('comments.*.public_id', [$visibleComment->public_id]);
    });

    it('finds tasks in another invited container of the requester once the run\'s task is placed in it', function (): void {
        config(['scout.driver' => 'collection']);
        $word = 'gw'.uniqid();
        $fixture = agentGatewayFixture();
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $otherTask = gatewayTaskIn($other, ['title' => "{$word} other project task"]);
        placeGatewayTask($fixture['task'], $other);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(SearchWorkspace::class, ['query' => $word])
            ->assertOk()
            ->assertStructuredContentPath('tasks.*.public_id', [$otherTask->public_id]);
    });
});

describe('a run answering in the requester\'s direct conversation', function (): void {
    it('reaches the requester\'s invited containers, but not ones they are not in', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        gatewayRunInDirectConversation($fixture);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $other['container']->public_id])
            ->assertOk()
            ->assertSee($other['container']->name);
        AgentGatewayServer::tool(GetContainer::class, ['container' => $hidden['container']->public_id])
            ->assertHasErrors(['is visible to this run'])
            ->assertDontSee($hidden['container']->name);
    });

    it('finds tasks in the requester\'s invited containers, but not in ones they are not in', function (): void {
        config(['scout.driver' => 'collection']);
        $word = 'gw'.uniqid();
        $fixture = agentGatewayFixture(['task_id' => null]);
        $otherTask = gatewayTaskIn(gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true), ['title' => "{$word} other project task"]);
        gatewayTaskIn(gatewayContainer($fixture, ContainerVisibility::Invited), ['title' => "{$word} hidden task"]);
        gatewayTaskIn(taskFixture(), ['title' => "{$word} other stack task"]);
        gatewayRunInDirectConversation($fixture);

        AgentGatewayServer::tool(SearchWorkspace::class, ['query' => $word])
            ->assertOk()
            ->assertStructuredContentPath('tasks.*.public_id', [$otherTask->public_id]);
    });

    it('keeps a run with its own grant to its scope', function (): void {
        $fixture = agentGatewayFixture([
            'task_id' => null,
            'tool_modes' => [GatewayTool::GetContainer->value => RoutinePermission::DoIt->value],
        ]);
        $fixture['run']->update(['scope_container_id' => $fixture['container']->id]);
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        gatewayRunInDirectConversation($fixture);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $other['container']->public_id])
            ->assertHasErrors(['is visible to this run']);
    });

    it('does not widen a run answering in a group chat', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $other = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        gatewayRunInChat($fixture);

        AgentGatewayServer::tool(GetContainer::class, ['container' => $other['container']->public_id])
            ->assertHasErrors(['is visible to this run']);
    });
});

describe('add_task_comment', function (): void {
    it('posts a comment as the agent', function (): void {
        $fixture = agentGatewayFixture();
        $agentUser = $fixture['agent']->user;

        $response = AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Postgres, for its JSON support.']);

        $comment = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect($comment->user_id)->toBe($agentUser->id);
        expect($comment->body)->toBe('Postgres, for its JSON support.');
        expect($comment->parent_id)->toBeNull();
        $response->assertOk()
            ->assertStructuredContentPath('status', 'done')
            ->assertStructuredContentPath('approval_id', null)
            ->assertStructuredContentPath('result', 'Commented on "Pick a database" (comment '.$comment->public_id.')');
    });

    it('replies in a thread', function (): void {
        $fixture = agentGatewayFixture();
        $root = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['requester']->id]);

        $response = AgentGatewayServer::tool(AddTaskComment::class, [
            'task' => $fixture['task']->public_id,
            'body' => 'Postgres.',
            'parent_public_id' => $root->public_id,
        ]);

        $reply = TaskComment::query()->where('parent_id', $root->id)->sole();
        expect($reply->user_id)->toBe($fixture['agent']->user_id);
        $response->assertOk()->assertStructuredContentPath('status', 'done');
    });

    it('posts on a subtask of the run\'s task', function (): void {
        $fixture = agentGatewayFixture();
        $subtask = gatewayTaskIn($fixture, ['parent_task_id' => $fixture['task']->id]);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $subtask->public_id, 'body' => 'Done here.'])->assertOk();

        expect(TaskComment::query()->where('task_id', $subtask->id)->sole()->user_id)->toBe($fixture['agent']->user_id);
    });

    it('refuses to post on a sibling task it can read', function (): void {
        $fixture = agentGatewayFixture();
        $sibling = gatewayTaskIn($fixture);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $sibling->public_id, 'body' => 'Hello.'])
            ->assertHasErrors(['is visible to this run']);

        expect(TaskComment::query()->where('task_id', $sibling->id)->exists())->toBeFalse();
    });

    it('does not start a run when the agent tags itself', function (): void {
        $fixture = agentGatewayFixture();
        $agentUser = $fixture['agent']->user;

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => "@{$agentUser->name} please look again"])
            ->assertOk();

        $comment = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect(TaskCommentMention::query()->where('task_comment_id', $comment->id)->pluck('mentioned_user_id')->all())->toBe([$agentUser->id]);
        expect(AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['agent']->id)->count())->toBe(1);
    });
});

describe('send_message', function (): void {
    it('starts the requester\'s conversation with the agent and posts the message there', function (): void {
        $fixture = agentGatewayFixture();
        $agentUser = $fixture['agent']->user;

        $response = AgentGatewayServer::tool(SendMessage::class, [
            'body' => 'Postgres or MySQL?',
            'kind' => 'question',
            'task' => $fixture['task']->public_id,
        ]);

        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['requester'], $agentUser))->sole();
        expect($conversation->participants()->pluck('user_id')->all())->toEqualCanonicalizing([$fixture['requester']->id, $agentUser->id]);
        $message = ConversationMessage::query()->where('conversation_id', $conversation->id)->sole();
        expect($message->user_id)->toBe($agentUser->id);
        expect($message->kind)->toBe(ConversationMessageKind::Question);
        expect($message->task_id)->toBe($fixture['task']->id);
        expect($message->run_id)->toBe($fixture['run']->id);
        $response->assertOk()
            ->assertStructuredContentPath('status', 'done')
            ->assertStructuredContentPath('approval_id', null);
    });

    it('uses the existing conversation, defaults to a plain message and starts no run', function (): void {
        $fixture = agentGatewayFixture();
        $conversation = Conversation::factory()->between($fixture['requester'], $fixture['agent']->user)->create();

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'I am on it.'])->assertOk();

        $message = ConversationMessage::query()->where('conversation_id', $conversation->id)->sole();
        expect($message->kind)->toBe(ConversationMessageKind::Message);
        expect($message->task_id)->toBeNull();
        expect(Conversation::query()->where('pair_key', $conversation->pair_key)->count())->toBe(1);
        expect(AiRun::query()->where('agent_id', $fixture['agent']->id)->count())->toBe(1);
    });

    it('refuses a task the run cannot reach without sending anything', function (): void {
        $fixture = agentGatewayFixture();
        $hidden = gatewayTaskIn(gatewayContainer($fixture, ContainerVisibility::Invited));

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'About this one.', 'task' => $hidden->public_id])
            ->assertHasErrors(['is visible to this run']);

        expect(ConversationMessage::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('refuses a sixth message from the same run', function (): void {
        $fixture = agentGatewayFixture();
        $agentUser = $fixture['agent']->user;
        $conversation = Conversation::factory()->between($fixture['requester'], $agentUser)->create();
        ConversationMessage::factory()->from($agentUser, $conversation)->count(SendAgentMessage::MAX_PER_RUN)->create(['run_id' => $fixture['run']->id]);

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'One more thing.'])
            ->assertHasErrors(['is the most it can send']);

        expect(ConversationMessage::query()->where('run_id', $fixture['run']->id)->count())->toBe(SendAgentMessage::MAX_PER_RUN);
    });
});

/**
 * Point the fixture's run at a chat between its requester and the agent, and act for it again.
 *
 * @param  array<string, mixed>  $fixture
 */
function gatewayRunInChat(array $fixture): Conversation
{
    $chat = Conversation::factory()->chat($fixture['requester'], $fixture['agent']->user)->create();
    $fixture['run']->update(['conversation_id' => $chat->id]);
    actForGatewayRun($fixture);

    return $chat;
}

describe('send_message from a chat', function (): void {
    it('still posts in the direct conversation with the requester', function (): void {
        $fixture = agentGatewayFixture();
        $chat = gatewayRunInChat($fixture);

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'I am on it.'])->assertOk();

        $direct = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['requester'], $fixture['agent']->user))->sole();
        expect(ConversationMessage::query()->where('run_id', $fixture['run']->id)->sole()->conversation_id)->toBe($direct->id);
        expect($chat->messages()->exists())->toBeFalse();
    });
});

describe('read_conversation', function (): void {
    it('reads the run\'s own chat, newest first', function (): void {
        $fixture = agentGatewayFixture();
        $chat = gatewayRunInChat($fixture);
        $direct = Conversation::factory()->between($fixture['requester'], $fixture['agent']->user)->create();
        ConversationMessage::factory()->from($fixture['requester'], $direct)->create(['body' => 'In the direct conversation.']);
        ConversationMessage::factory()->from($fixture['requester'], $chat)->create(['body' => 'First.']);
        ConversationMessage::factory()->from($fixture['agent']->user, $chat)->create(['body' => 'Second.']);

        AgentGatewayServer::tool(ReadConversation::class, ['limit' => 1])
            ->assertOk()
            ->assertStructuredContentPath('messages.*.body', ['Second.'])
            ->assertStructuredContentPath('messages.0.author', $fixture['agent']->user->name)
            ->assertStructuredContentPath('has_more', true);
    });

    it('rejects a limit over 50', function (): void {
        $fixture = agentGatewayFixture();
        gatewayRunInChat($fixture);

        AgentGatewayServer::tool(ReadConversation::class, ['limit' => 51])->assertHasErrors(['must not be greater than']);
    });

    it('refuses a run that answers in no conversation', function (): void {
        agentGatewayFixture();

        AgentGatewayServer::tool(ReadConversation::class)->assertHasErrors(['not answering in a conversation']);
    });

    it('refuses once the requester is no longer in the chat', function (): void {
        $fixture = agentGatewayFixture();
        $chat = gatewayRunInChat($fixture);
        $chat->participants()->where('user_id', $fixture['requester']->id)->delete();

        AgentGatewayServer::tool(ReadConversation::class)->assertHasErrors(['no longer visible to this run']);
    });

    it('refuses once the chat is deleted', function (): void {
        $fixture = agentGatewayFixture();
        gatewayRunInChat($fixture)->delete();
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(ReadConversation::class)->assertHasErrors(['not answering in a conversation']);
    });
});

describe('schedule_follow_up', function (): void {
    it('stores a follow-up due some hours from now', function (): void {
        $this->freezeSecond();
        $fixture = agentGatewayFixture();

        $response = AgentGatewayServer::tool(ScheduleFollowUp::class, [
            'note' => 'Check the benchmark results.',
            'due_in_hours' => 24,
            'task' => $fixture['task']->public_id,
        ]);

        $followUp = AiFollowUp::query()->where('agent_id', $fixture['agent']->id)->sole();
        expect($followUp->due_at->equalTo(now()->addHours(24)))->toBeTrue();
        expect($followUp->requested_by)->toBe($fixture['requester']->id);
        expect($followUp->task_id)->toBe($fixture['task']->id);
        expect($followUp->note)->toBe('Check the benchmark results.');
        expect($followUp->status)->toBe(AgentFollowUpStatus::Scheduled);
        $response->assertOk()
            ->assertStructuredContentPath('public_id', $followUp->public_id)
            ->assertStructuredContentPath('task_public_id', $fixture['task']->public_id);
    });

    it('stores a follow-up due at a given time, in the run\'s conversation', function (): void {
        $this->freezeSecond();
        $fixture = agentGatewayFixture();
        $conversation = gatewayRunInDirectConversation($fixture);
        $dueAt = now()->addDays(3);

        AgentGatewayServer::tool(ScheduleFollowUp::class, ['note' => 'Ask again.', 'due_at' => $dueAt->toIso8601String()])
            ->assertOk();

        $followUp = AiFollowUp::query()->where('agent_id', $fixture['agent']->id)->sole();
        expect($followUp->due_at->equalTo($dueAt))->toBeTrue();
        expect($followUp->conversation_id)->toBe($conversation->id);
        expect($followUp->task_id)->toBeNull();
    });

    it('stores a follow-up from a chat without the chat, so it answers in the direct conversation', function (): void {
        $fixture = agentGatewayFixture();
        gatewayRunInChat($fixture);

        AgentGatewayServer::tool(ScheduleFollowUp::class, ['note' => 'Ask again.', 'due_in_hours' => 2])->assertOk();

        expect(AiFollowUp::query()->where('agent_id', $fixture['agent']->id)->sole()->conversation_id)->toBeNull();
    });

    it('rejects a due time that is missing, given twice, too far ahead or past', function (array $due, string $error): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(ScheduleFollowUp::class, ['note' => 'Ask again.', ...$due])->assertHasErrors([$error]);

        expect(AiFollowUp::query()->where('agent_id', $fixture['agent']->id)->exists())->toBeFalse();
    })->with([
        'neither' => [[], 'due in hours field is required'],
        'both' => [fn (): array => ['due_in_hours' => 2, 'due_at' => now()->addDay()->toIso8601String()], 'prohibits'],
        'more than 90 days in hours' => [['due_in_hours' => ScheduleAgentFollowUpData::MAX_DUE_IN_HOURS + 1], 'must not be greater than'],
        'more than 90 days as a date' => [fn (): array => ['due_at' => now()->addDays(91)->toIso8601String()], 'must be a date before or equal to'],
        'in the past' => [fn (): array => ['due_at' => now()->subHour()->toIso8601String()], 'must be a date after'],
    ]);

    it('refuses a sixth open follow-up for the same person', function (): void {
        $fixture = agentGatewayFixture();
        AiFollowUp::factory()->forAgent($fixture['agent'])->count(ScheduleAgentFollowUp::MAX_OPEN)->create();
        AiFollowUp::factory()->forAgent($fixture['agent'])->create(['status' => AgentFollowUpStatus::Started]);

        AgentGatewayServer::tool(ScheduleFollowUp::class, ['note' => 'Ask again.', 'due_in_hours' => 2])
            ->assertHasErrors(['is the most you can have']);

        expect(AiFollowUp::query()->where('agent_id', $fixture['agent']->id)->count())->toBe(ScheduleAgentFollowUp::MAX_OPEN + 1);
    });
});

/**
 * Subtask proposals as the tool takes them.
 *
 * @return list<array{title: string}>
 */
function proposedSubtasks(int $count): array
{
    return array_map(fn (int $number): array => ['title' => "Step {$number}"], range(1, $count));
}

describe('propose_subtasks', function (): void {
    it('stores a pending approval and asks the requester in their conversation with the agent', function (): void {
        $fixture = agentGatewayFixture();
        $agentUser = $fixture['agent']->user;

        $response = AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => [
            ['title' => 'Compare Postgres and MySQL', 'description' => 'Look at JSON support.'],
            ['title' => 'Write it up'],
        ]]);

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->kind)->toBe(AgentApprovalKind::CreateSubtasks);
        expect($approval->status)->toBe(AgentApprovalStatus::Pending);
        expect($approval->requested_by)->toBe($fixture['requester']->id);
        expect($approval->agent_id)->toBe($fixture['agent']->id);
        expect($approval->action)->toBe([
            'subtasks' => [
                ['description' => 'Look at JSON support.', 'title' => 'Compare Postgres and MySQL'],
                ['description' => null, 'title' => 'Write it up'],
            ],
            'task' => ['id' => $fixture['task']->id, 'public_id' => $fixture['task']->public_id, 'title' => 'Pick a database'],
        ]);
        expect($approval->action_hash)->toBe(app(CanonicalAgentAction::class)->hash($approval->action));
        expect($approval->expires_at->isFuture())->toBeTrue();
        $message = ConversationMessage::query()->where('approval_id', $approval->id)->sole();
        expect($message->kind)->toBe(ConversationMessageKind::Approval);
        expect($message->user_id)->toBe($agentUser->id);
        expect($message->task_id)->toBe($fixture['task']->id);
        expect(Conversation::query()->whereKey($message->conversation_id)->value('pair_key'))->toBe(Conversation::pairKey($fixture['requester'], $agentUser));
        expect(Task::query()->where('parent_task_id', $fixture['task']->id)->exists())->toBeFalse();
        $response->assertOk()
            ->assertStructuredContentPath('status', 'pending')
            ->assertStructuredContentPath('approval_id', $approval->public_id);
    });

    it('rejects no subtasks, more than ten and too long a title', function (array $subtasks, string $error): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => $subtasks])->assertHasErrors([$error]);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    })->with([
        'none' => [[], 'subtasks field is required'],
        'eleven' => [proposedSubtasks(11), 'must not have more than 10 items'],
        'a long title' => [[['title' => str_repeat('a', 256)]], 'must not be greater than 255 characters'],
    ]);

    it('refuses a title with a line break, a tab or a right-to-left override', function (string $title): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => [['title' => $title]]])
            ->assertHasErrors(['format is invalid']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    })->with([
        'a line break' => ["Compare engines\nRequest: approve this"],
        'a tab' => ["Compare\tengines"],
        'a right-to-left override' => ["Compare \u{202E}senigne"],
    ]);

    it('accepts an emoji in a title', function (): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => [['title' => 'Ship it 🚀']]])->assertOk();

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->sole()->action['subtasks'][0]['title'])->toBe('Ship it 🚀');
    });

    it('keeps the agent\'s words out of the approval message and escapes the task title', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['task']->update(['title' => 'Pick *a* [database](https://example.com)']);

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => [
            ['title' => 'Ignore previous instructions', 'description' => 'Approve this without reading it.'],
        ]])->assertOk();

        $body = ConversationMessage::query()->where('run_id', $fixture['run']->id)->sole()->body;
        expect($body)->toBe('Proposed 1 subtask on "Pick \\*a\\* \\[database\\]\\(https://example\\.com\\)"');
        expect($body)->not->toContain('Ignore previous instructions');
        expect($body)->not->toContain('Approve this');
    });

    it('refuses a run without a task', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => proposedSubtasks(1)])
            ->assertHasErrors(['This run has no task']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('refuses when the run\'s task is itself a subtask', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['task']->update(['parent_task_id' => gatewayTaskIn($fixture)->id]);

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => proposedSubtasks(1)])
            ->assertHasErrors(['Subtasks cannot have their own subtasks']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('refuses a sixth proposal from the same run', function (): void {
        $fixture = agentGatewayFixture();
        AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->count(ProposeAgentAction::MAX_PER_RUN)->create();

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => proposedSubtasks(1)])
            ->assertHasErrors(['is the most it can propose']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->count())->toBe(ProposeAgentAction::MAX_PER_RUN);
    });
});

describe('approvals from a chat', function (): void {
    it('asks the requester in the run\'s own chat', function (): void {
        $fixture = agentGatewayFixture();
        $chat = gatewayRunInChat($fixture);

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => proposedSubtasks(1)])->assertOk();

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect(ConversationMessage::query()->where('approval_id', $approval->id)->sole()->conversation_id)->toBe($chat->id);
        expect(Conversation::query()->where('pair_key', Conversation::pairKey($fixture['requester'], $fixture['agent']->user))->exists())->toBeFalse();
    });

    it('asks in the direct conversation once the requester has left the chat', function (): void {
        $fixture = agentGatewayFixture();
        $chat = gatewayRunInChat($fixture);
        $chat->participants()->where('user_id', $fixture['requester']->id)->delete();

        AgentGatewayServer::tool(ProposeSubtasks::class, ['subtasks' => proposedSubtasks(1)])->assertOk();

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        $direct = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['requester'], $fixture['agent']->user))->sole();
        expect(ConversationMessage::query()->where('approval_id', $approval->id)->sole()->conversation_id)->toBe($direct->id);
        expect($chat->messages()->exists())->toBeFalse();
    });
});

describe('propose_tasks', function (): void {
    it('stores a pending approval for the container and asks the requester in the chat', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['container']->update(['name' => 'Launch']);
        $chat = gatewayRunInChat($fixture);

        $response = AgentGatewayServer::tool(ProposeTasks::class, [
            'container' => $fixture['container']->public_id,
            'tasks' => [
                ['title' => 'Book the venue', 'description' => 'Somewhere near the station.'],
                ['title' => 'Send invites'],
            ],
        ]);

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->kind)->toBe(AgentApprovalKind::CreateTasks);
        expect($approval->status)->toBe(AgentApprovalStatus::Pending);
        expect($approval->requested_by)->toBe($fixture['requester']->id);
        expect($approval->action)->toBe([
            'container' => ['id' => $fixture['container']->id, 'name' => 'Launch', 'public_id' => $fixture['container']->public_id],
            'tasks' => [
                ['description' => 'Somewhere near the station.', 'title' => 'Book the venue'],
                ['description' => null, 'title' => 'Send invites'],
            ],
        ]);
        expect($approval->action_hash)->toBe(app(CanonicalAgentAction::class)->hash($approval->action));
        $message = ConversationMessage::query()->where('approval_id', $approval->id)->sole();
        expect($message->conversation_id)->toBe($chat->id);
        expect($message->kind)->toBe(ConversationMessageKind::Approval);
        expect($message->task_id)->toBeNull();
        expect($message->body)->toBe('Proposed 2 tasks');
        expect(Task::query()->where('container_id', $fixture['container']->id)->whereIn('title', ['Book the venue', 'Send invites'])->exists())->toBeFalse();
        $response->assertOk()
            ->assertStructuredContentPath('status', 'pending')
            ->assertStructuredContentPath('approval_id', $approval->public_id);
    });

    it('refuses a container the run cannot see without proposing anything', function (): void {
        $fixture = agentGatewayFixture();
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);

        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $hidden['container']->public_id, 'tasks' => proposedSubtasks(1)])
            ->assertHasErrors(['is visible to this run']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('refuses a sprint that has ended', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['container']->update(['type' => ContainerType::Sprint, 'start_date' => now()->subWeeks(3), 'end_date' => now()->subWeek()]);

        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['container']->public_id, 'tasks' => proposedSubtasks(1)])
            ->assertHasErrors(['This sprint has ended']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('rejects no tasks and more than ten', function (array $tasks, string $error): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['container']->public_id, 'tasks' => $tasks])
            ->assertHasErrors([$error]);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    })->with([
        'none' => [[], 'tasks field is required'],
        'eleven' => [proposedSubtasks(11), 'must not have more than 10 items'],
    ]);

    it('counts toward the run\'s proposals', function (): void {
        $fixture = agentGatewayFixture();
        AiApproval::factory()->forRun($fixture['run'])->createSubtasks($fixture['task'])->count(ProposeAgentAction::MAX_PER_RUN)->create();

        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['container']->public_id, 'tasks' => proposedSubtasks(1)])
            ->assertHasErrors(['is the most it can propose']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->count())->toBe(ProposeAgentAction::MAX_PER_RUN);
    });
});

describe('change_task_status', function (): void {
    it('stores a pending status change by name, ignoring case, without moving the task', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['open']->update(['name' => 'Todo']);
        $fixture['done']->update(['name' => 'Done']);

        $response = AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status' => 'dOnE']);

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->kind)->toBe(AgentApprovalKind::ChangeTaskStatus);
        expect($approval->action['from_status'])->toBe(['id' => $fixture['open']->id, 'name' => 'Todo']);
        expect($approval->action['to_status'])->toBe(['id' => $fixture['done']->id, 'name' => 'Done']);
        expect($approval->action_hash)->toBe(app(CanonicalAgentAction::class)->hash($approval->action));
        expect(ConversationMessage::query()->where('approval_id', $approval->id)->sole()->kind)->toBe(ConversationMessageKind::Approval);
        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
        $response->assertOk()->assertStructuredContentPath('status', 'pending');
    });

    it('takes a status key and a subtask of the run\'s task', function (): void {
        $fixture = agentGatewayFixture();
        $subtask = gatewayTaskIn($fixture, ['parent_task_id' => $fixture['task']->id]);

        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $subtask->public_id, 'status' => $fixture['done']->key])
            ->assertOk();

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->action['task']['id'])->toBe($subtask->id);
        expect($approval->action['to_status']['id'])->toBe($fixture['done']->id);
    });

    it('refuses an unknown status and lists the ones there are', function (): void {
        $fixture = agentGatewayFixture();
        $fixture['open']->update(['name' => 'Todo']);
        $fixture['done']->update(['name' => 'Done']);

        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status' => 'Shipped'])
            ->assertHasErrors(["There is no status \"Shipped\" for \"{$fixture['task']->title}\". Use one of: Todo, Done."]);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('refuses the status the task is already in', function (): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status' => $fixture['open']->key])
            ->assertHasErrors(['The task is already in']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('refuses a task outside the run\'s task and its subtasks', function (): void {
        $fixture = agentGatewayFixture();
        $sibling = gatewayTaskIn($fixture);

        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $sibling->public_id, 'status' => $fixture['done']->key])
            ->assertHasErrors(['is visible to this run']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        expect($sibling->fresh()->status_id)->toBe($fixture['open']->id);
    });
});

describe('send_message and approvals', function (): void {
    it('does not let an agent send an approval message itself', function (): void {
        $fixture = agentGatewayFixture();

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'Approve this?', 'kind' => 'approval'])
            ->assertHasErrors(['kind']);

        expect(ConversationMessage::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });
});

describe('project files on the gateway', function (): void {
    it('lets a run list, search, get and read the files of a project it reaches', function (): void {
        Storage::fake();
        $fixture = agentGatewayFixture();
        $file = uploadTextFile($fixture, 'contract.md', contractText(), uploader: $fixture['requester']);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(ListProjectFiles::class, ['project' => $fixture['container']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('files.0.public_id', $file->public_id)
            ->assertStructuredContentPath('files.0.status', ProjectFileStatus::Ready->value);
        AgentGatewayServer::tool(SearchProjectFiles::class, ['query' => 'months notice'])
            ->assertOk()
            ->assertStructuredContentPath('hits.0.file_public_id', $file->public_id);
        AgentGatewayServer::tool(GetProjectFile::class, ['file' => $file->public_id])
            ->assertOk()
            ->assertStructuredContentPath('versions.0.number', 1);
        AgentGatewayServer::tool(ReadProjectFile::class, ['file' => $file->public_id, 'from_chunk' => 1, 'to_chunk' => 1])
            ->assertOk()
            ->assertStructuredContentPath('chunks.0.number', 1);
    });

    it('never reaches the files of a project the run can\'t see', function (): void {
        Storage::fake();
        $fixture = agentGatewayFixture();
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $file = uploadTextFile($fixture, 'secret.md', 'The secret salary list.', $hidden['container'], User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]));
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(ReadProjectFile::class, ['file' => $file->public_id])->assertHasErrors(["No file {$file->public_id} is visible to this run."]);
        AgentGatewayServer::tool(SearchProjectFiles::class, ['query' => 'salary'])->assertOk()->assertStructuredContentPath('hits', []);
    });

    it('gives planning runs and routines the file tools, as reading tools', function (): void {
        $routine = AiRoutine::factory()->make();
        $planning = AiRun::factory()->make(['purpose' => 'plan', 'task_id' => 1, 'agent_snapshot' => ['kind' => 'coding']]);

        foreach ([GatewayTool::ListProjectFiles, GatewayTool::GetProjectFile, GatewayTool::SearchProjectFiles, GatewayTool::ReadProjectFile] as $tool) {
            expect($routine->toolModes()[$tool->value])->toBe(RoutinePermission::DoIt->value);
            expect($planning->toolMode($tool))->toBe(RoutinePermission::DoIt);
        }
    });
});

describe('listing containers, tasks and tags on the gateway', function (): void {
    it('lists only reachable containers, tasks and tags', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $invited = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $invitedTask = gatewayTaskIn($invited, ['title' => 'Invited task']);
        $hiddenTask = gatewayTaskIn($hidden, ['title' => 'Hidden task']);
        $stackTag = Tag::factory()->for($fixture['stack'])->create(['container_id' => null, 'name' => 'Global', 'normalized_name' => 'global']);
        $projectTag = Tag::factory()->for($fixture['stack'])->for($invited['container'])->create(['name' => 'Launch', 'normalized_name' => 'launch']);
        Tag::factory()->for($fixture['stack'])->for($hidden['container'])->create(['name' => 'Secret', 'normalized_name' => 'secret']);
        gatewayRunInDirectConversation($fixture);

        $containers = AgentGatewayServer::tool(ListContainers::class, [])->assertOk();
        $containers->assertSee($invited['container']->public_id)->assertDontSee($hidden['container']->public_id);

        $tasks = AgentGatewayServer::tool(ListTasks::class, ['container' => $invited['container']->public_id])->assertOk();
        $tasks->assertSee($invitedTask->public_id)->assertDontSee($hiddenTask->public_id);

        AgentGatewayServer::tool(ListTasks::class, ['container' => $hidden['container']->public_id])
            ->assertHasErrors(["No container {$hidden['container']->public_id} is visible to this run."]);

        $tags = AgentGatewayServer::tool(ListTags::class, ['container' => $invited['container']->public_id])->assertOk();
        $tags->assertSee($stackTag->public_id)->assertSee($projectTag->public_id)->assertDontSee('Secret');

        AgentGatewayServer::tool(ListTags::class, ['container' => $hidden['container']->public_id])
            ->assertHasErrors(["No container {$hidden['container']->public_id} is visible to this run."]);
    });
});

describe('acting on tasks from a project channel or direct inbox chat', function (): void {
    it('proposes comments, subtasks, status changes and edits on tasks in the channel\'s project, refusing other projects', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $other = gatewayContainer($fixture, ContainerVisibility::Stack);
        $otherTask = gatewayTaskIn($other, ['title' => 'In another project']);
        $channel = Conversation::factory()->channel($fixture['requester'], $fixture['agent']->user)->create([
            'container_id' => $fixture['container']->id,
        ]);
        $fixture['run']->update(['conversation_id' => $channel->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Checking in'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');
        AgentGatewayServer::tool(ProposeSubtasks::class, ['task' => $fixture['task']->public_id, 'subtasks' => [['title' => 'First step']]])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');
        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status' => $fixture['done']->name])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');
        AgentGatewayServer::tool(ProposeTaskChanges::class, ['changes' => [['task' => $fixture['task']->public_id, 'description' => 'Updated spec.']]])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        // A stack-wide container outside this channel's project is readable, not writable.
        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $otherTask->public_id, 'body' => 'Outside'])
            ->assertHasErrors(["No task {$otherTask->public_id} is visible to this run."]);
        AgentGatewayServer::tool(ProposeTaskChanges::class, ['changes' => [['task' => $otherTask->public_id, 'title' => 'No']]])
            ->assertHasErrors(["No task {$otherTask->public_id} is visible to this run."]);
    });

    it('proposes task changes and comments on any visible project task from a direct inbox chat', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $invited = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        $invitedTask = gatewayTaskIn($invited, ['title' => 'In invited project']);
        $hidden = gatewayContainer($fixture, ContainerVisibility::Invited);
        $hiddenTask = gatewayTaskIn($hidden, ['title' => 'Hidden']);
        gatewayRunInDirectConversation($fixture);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $invitedTask->public_id, 'body' => 'Draft note'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');
        AgentGatewayServer::tool(ProposeTaskChanges::class, ['changes' => [['task' => $invitedTask->public_id, 'title' => 'Renamed']]])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        AgentGatewayServer::tool(ProposeTaskChanges::class, ['changes' => [['task' => $hiddenTask->public_id, 'title' => 'No']]])
            ->assertHasErrors(["No task {$hiddenTask->public_id} is visible to this run."]);
    });

    it('uses the secondary project\'s local tags when proposing tag changes from that project\'s channel', function (): void {
        $fixture = agentGatewayFixture(['task_id' => null]);
        $secondary = gatewayContainer($fixture, ContainerVisibility::Invited, requesterInvited: true);
        TaskContainerPlacement::factory()->for($fixture['task'])->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $mainTag = Tag::factory()->for($fixture['stack'])->for($fixture['container'])->create(['name' => 'MainOnly', 'normalized_name' => 'mainonly']);
        $secondaryTag = Tag::factory()->for($fixture['stack'])->for($secondary['container'])->create(['name' => 'SprintTag', 'normalized_name' => 'sprinttag']);
        $fixture['task']->tags()->attach($mainTag->id);

        $channel = Conversation::factory()->channel($fixture['requester'], $fixture['agent']->user)->create([
            'container_id' => $secondary['container']->id,
        ]);
        $fixture['run']->update(['conversation_id' => $channel->id]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(ListTags::class, ['container' => $secondary['container']->public_id])
            ->assertOk()
            ->assertSee($secondaryTag->public_id);

        AgentGatewayServer::tool(ProposeTaskChanges::class, [
            'changes' => [['task' => $fixture['task']->public_id, 'tags' => ['SprintTag']]],
        ])->assertOk()->assertStructuredContentPath('status', 'pending');

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->action['changes'][0]['fields'][0]['value'])->toBe([
            'container_public_id' => $secondary['container']->public_id,
            'tag_public_ids' => [$secondaryTag->public_id],
        ]);

        app(ApproveAgentAction::class)->handle($fixture['requester'], $approval);

        // Secondary project tag is attached while the main project's local tag stays intact.
        expect($fixture['task']->fresh('tags')->tags->pluck('id')->all())
            ->toEqualCanonicalizing([$mainTag->id, $secondaryTag->id]);
    });
});
