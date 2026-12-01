<?php

use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\AgentQuestion\Helpers\ResumeAskedAgent;
use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRun\GetTaskAgentPanel;
use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\DeleteTaskComment;
use App\Enums\ActivityKind;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Enums\TaskAgentState;
use App\Enums\TaskCommentAgentKind;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\AskOnTask;
use App\Models\AgentLaneRule;
use App\Models\AiRun;
use App\Models\AiRunToken;
use App\Models\AiTaskAgentState;
use App\Models\Conversation;
use App\Models\Status;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Frank, a coding agent, started on the fixture's task (or the given run of his) and claimed by his runtime, with this
 * request acting for the run's token, as the gateway middleware does.
 *
 * @param  array<string, mixed>  $fixture
 * @return array{run: AiRun, tools: list<string>, attempt: string}
 */
function askingRun(array $fixture, ?AiRun $run = null): array
{
    $run ??= startCodingRun($fixture);
    $claim = syncAgentRuntime($fixture)->claims[0];
    $token = AiRunToken::query()->whereHas('attempt', fn ($attempt) => $attempt->where('run_id', $run->id))->sole()->fresh(['attempt.run.agent.user', 'attempt.run.requester']);

    app(RunGatewayContext::class)->actFor($token);
    test()->actingAs($token->attempt->run->agent->user);

    return ['run' => $run->fresh(), 'tools' => $claim->gateway->tools, 'attempt' => $claim->attempt];
}

/**
 * @param  array<string, mixed>  $fixture
 */
function askQuestion(array $fixture, string $question = 'Should the export include archived tasks?'): void
{
    AgentGatewayServer::tool(AskOnTask::class, ['question' => $question])->assertOk();
}

/**
 * Report the claimed run as finished.
 *
 * @param  array<string, mixed>  $fixture
 */
function endAskingRun(array $fixture, string $attempt): void
{
    syncAgentRuntime($fixture, attempts: [['attempt' => $attempt, 'state' => AgentRunStatus::Succeeded->value, 'summary' => 'I asked about archived tasks.']]);
}

/**
 * A reply in the question's thread.
 *
 * @param  array<string, mixed>  $fixture
 */
function replyToQuestion(array $fixture, User $author, string $body = 'Yes, include them.'): void
{
    $question = TaskComment::query()->where('task_id', $fixture['task']->id)->where('agent_kind', TaskCommentAgentKind::Question)->latest('id')->firstOrFail();

    app(CreateTaskComment::class)->handle($author, $fixture['task'], CreateTaskCommentData::from(['body' => $body, 'parent_public_id' => $question->public_id]));
}

describe('who may ask', function (): void {
    it('lets a coding run on a task ask, and tells it how', function (): void {
        $fixture = codingAgentFixture();

        $asking = askingRun($fixture);

        expect($asking['tools'])->toContain(GatewayTool::AskOnTask->value);
        expect($asking['run']->prompt)->toContain(QueueAgentRun::ASK_INSTRUCTION);
    });

    it('never lets another kind of agent ask, nor tells it how', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::General);

        $asking = askingRun($fixture);

        expect($asking['tools'])->not->toContain(GatewayTool::AskOnTask->value);
        expect($asking['run']->prompt)->not->toContain('ask_on_task');
    });

    it('never lets a coding run that answers in a conversation ask', function (): void {
        $fixture = codingAgentFixture();
        $conversation = Conversation::factory()->between($fixture['user'], $fixture['agent']->user)->create();

        $run = app(QueueAgentRun::class)->inConversation($fixture['user'], $fixture['agent'], $conversation, 'Hi', $fixture['task']);

        expect($run->prompt)->not->toContain('ask_on_task');
        expect($run->mayAskOnTask())->toBeFalse();
    });
});

describe('asking', function (): void {
    it('posts the question as the agent, marked as a question, and waits for the person who started the run', function (): void {
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);

        AgentGatewayServer::tool(AskOnTask::class, ['question' => 'Should the export include archived tasks?'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');

        $question = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect($question->agent_kind)->toBe(TaskCommentAgentKind::Question);
        expect($question->user_id)->toBe($fixture['agent']->user_id);
        expect($asking['run']->fresh()->asked_comment_id)->toBe($question->id);

        $state = AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->sole();
        expect($state->state)->toBe(TaskAgentState::WaitingForAnswer);
        expect($state->comment_id)->toBe($question->id);
        expect($state->waiting_for_user_id)->toBe($fixture['user']->id);

        $panelState = app(GetTaskAgentPanel::class)->handle($fixture['user'], $fixture['task'])->agent_states[0];
        expect($panelState->waiting_for_you)->toBeTrue();
        expect($panelState->comment_public_id)->toBe($question->public_id);
    });

    it('asks once per run', function (): void {
        $fixture = codingAgentFixture();
        askingRun($fixture);
        askQuestion($fixture);

        AgentGatewayServer::tool(AskOnTask::class, ['question' => 'And another thing?'])
            ->assertHasErrors(['You\'ve already asked; end your run.']);
    });

    it('replaces an earlier question of the same agent on the task', function (): void {
        $fixture = codingAgentFixture();
        $first = askingRun($fixture);
        askQuestion($fixture, 'First?');
        endAskingRun($fixture, $first['attempt']);

        askingRun($fixture);
        askQuestion($fixture, 'Second?');

        $state = AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->sole();
        expect(TaskComment::query()->find($state->comment_id)->body)->toBe('Second?');
    });
});

describe('when the asking run ends', function (): void {
    it('posts nothing more, gives no todo, and tells the person there is a question', function (): void {
        Notification::fake();
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);
        askQuestion($fixture);

        endAskingRun($fixture, $asking['attempt']);

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->count())->toBe(1);
        expect(Todo::query()->where('user_id', $fixture['user']->id)->exists())->toBeFalse();
        Notification::assertSentTo($fixture['user'], ActivityNotification::class, fn (ActivityNotification $note): bool => $note->kind === ActivityKind::AgentQuestion
            && $note->title === 'Frank has a question on Pick a database');
    });

    it('moves the task into the agent\'s waiting lane, never to done', function (): void {
        $fixture = codingAgentFixture();
        $waiting = Status::factory()->for($fixture['set'])->create(['key' => 'waiting', 'sort_order' => 2]);
        saveAgentLanes($fixture, $fixture['agent'], ['waiting_status_key' => 'waiting', 'done_status_key' => $fixture['done']->key]);
        $asking = askingRun($fixture);
        askQuestion($fixture);

        endAskingRun($fixture, $asking['attempt']);

        expect($fixture['task']->fresh()->status_id)->toBe($waiting->id);
    });

    it('leaves the task where it is without a waiting lane', function (): void {
        $fixture = codingAgentFixture();
        saveAgentLanes($fixture, $fixture['agent'], ['done_status_key' => $fixture['done']->key]);
        $statusId = $fixture['task']->status_id;
        $asking = askingRun($fixture);
        askQuestion($fixture);

        endAskingRun($fixture, $asking['attempt']);

        expect($fixture['task']->fresh()->status_id)->toBe($statusId);
    });

    it('rejects a waiting lane that is not one of the project\'s statuses', function (): void {
        $fixture = codingAgentFixture();

        expectValidationError(fn () => saveAgentLanes($fixture, $fixture['agent'], ['waiting_status_key' => 'nope']), 'waiting_status_key');
    });
});

describe('answering', function (): void {
    it('starts the agent again with the thread when the person who started the run answers', function (): void {
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);
        askQuestion($fixture);
        endAskingRun($fixture, $asking['attempt']);

        replyToQuestion($fixture, $fixture['user']);

        $resumed = agentRuns($fixture)->whereKeyNot($asking['run']->id)->sole();
        expect($resumed->prompt)->toStartWith(ResumeAskedAgent::PROMPT);
        expect($resumed->comment_id)->toBeNull();
        expect($resumed->requested_by)->toBe($fixture['user']->id);
        expect(array_column($resumed->context_snapshot['thread'], 'body'))->toBe(['Should the export include archived tasks?', 'Yes, include them.']);
        expect($resumed->context_snapshot['branch'])->toBe($asking['run']->context_snapshot['branch']);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('treats anyone else\'s reply as an ordinary comment', function (): void {
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);
        askQuestion($fixture);
        endAskingRun($fixture, $asking['attempt']);

        replyToQuestion($fixture, User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]));

        expect(agentRuns($fixture)->count())->toBe(1);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeTrue();
    });

    it('forgets the question when the agent is removed from the task, or its run is cancelled', function (): void {
        $fixture = codingAgentFixture();
        assignTaskToFixtureAgent($fixture);
        $run = agentRuns($fixture)->sole();
        AiTaskAgentState::factory()->create(['task_id' => $fixture['task']->id, 'agent_id' => $fixture['agent']->id, 'waiting_for_user_id' => $fixture['user']->id]);

        app(CancelAgentRun::class)->handle($run);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();

        AiTaskAgentState::factory()->create(['task_id' => $fixture['task']->id, 'agent_id' => $fixture['agent']->id, 'waiting_for_user_id' => $fixture['user']->id]);
        app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [],
        ]), $fixture['user']);

        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });
});

describe('answers that come early, late or not at all', function (): void {
    it('keeps an answer that comes while the asking run is still going, and starts the agent again when it ends', function (): void {
        Notification::fake();
        $fixture = codingAgentFixture();
        $waiting = Status::factory()->for($fixture['set'])->create(['key' => 'waiting', 'sort_order' => 2]);
        saveAgentLanes($fixture, $fixture['agent'], ['waiting_status_key' => 'waiting']);
        $asking = askingRun($fixture);
        askQuestion($fixture);

        replyToQuestion($fixture, $fixture['user']);

        expect(agentRuns($fixture)->count())->toBe(1);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->sole()->answer_comment_id)->not->toBeNull();

        endAskingRun($fixture, $asking['attempt']);

        expect(agentRuns($fixture)->count())->toBe(2);
        expect($fixture['task']->fresh()->status_id)->not->toBe($waiting->id);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
        Notification::assertNotSentTo($fixture['user'], ActivityNotification::class, fn (ActivityNotification $note): bool => $note->kind === ActivityKind::AgentQuestion);
    });

    it('reports a run that asked and then failed, and its question still waits', function (): void {
        Notification::fake();
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);
        askQuestion($fixture);

        syncAgentRuntime($fixture, attempts: [['attempt' => $asking['attempt'], 'state' => AgentRunStatus::Failed->value, 'error_code' => 'timeout']]);

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->count())->toBe(2);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeTrue();
        Notification::assertSentTo($fixture['user'], ActivityNotification::class, fn (ActivityNotification $note): bool => $note->kind === ActivityKind::AgentQuestion);
    });

    it('lets a reply that also tags the agent start it once', function (): void {
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);
        askQuestion($fixture);
        endAskingRun($fixture, $asking['attempt']);
        $question = TaskComment::query()->where('task_id', $fixture['task']->id)->where('agent_kind', TaskCommentAgentKind::Question)->sole();

        app(CreateTaskComment::class)->handle($fixture['user'], $fixture['task'], CreateTaskCommentData::from([
            'body' => '@Frank yes, include them.',
            'parent_public_id' => $question->public_id,
            'mentioned_user_emails' => [$fixture['agent']->user->email],
        ]));

        expect(agentRuns($fixture)->count())->toBe(2);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('only forgets the question when the person may no longer run the agent', function (): void {
        $fixture = codingAgentFixture();
        $asking = askingRun($fixture);
        askQuestion($fixture);
        endAskingRun($fixture, $asking['attempt']);
        $fixture['agent']->update(['active' => false]);

        replyToQuestion($fixture, $fixture['user']);

        expect(agentRuns($fixture)->count())->toBe(1);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });

    it('moves the task back from the waiting lane into the start lane when the agent carries on', function (): void {
        $fixture = codingAgentFixture();
        $working = Status::factory()->for($fixture['set'])->create(['key' => 'working', 'sort_order' => 2]);
        $waiting = Status::factory()->for($fixture['set'])->create(['key' => 'waiting', 'sort_order' => 3]);
        saveAgentLanes($fixture, $fixture['agent'], ['start_status_key' => 'working', 'waiting_status_key' => 'waiting']);
        $asking = askingRun($fixture);
        askQuestion($fixture);
        endAskingRun($fixture, $asking['attempt']);
        expect($fixture['task']->fresh()->status_id)->toBe($waiting->id);

        replyToQuestion($fixture, $fixture['user']);
        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($working->id);
    });

    it('never pulls the task into the waiting lane from where a person moved it', function (): void {
        $fixture = codingAgentFixture();
        Status::factory()->for($fixture['set'])->create(['key' => 'waiting', 'sort_order' => 3]);
        saveAgentLanes($fixture, $fixture['agent'], ['waiting_status_key' => 'waiting']);
        $asking = askingRun($fixture);
        askQuestion($fixture);
        $this->actingAs($fixture['user']);
        app(ChangeTaskStatus::class)->handle($fixture['task']->fresh(), ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]), $fixture['user']);

        endAskingRun($fixture, $asking['attempt']);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['done']->id);
    });

    it('answers in the thread again when the asking run answered a tagged comment', function (): void {
        $fixture = codingAgentFixture();
        $tag = app(CreateTaskComment::class)->create($fixture['user'], $fixture['task'], CreateTaskCommentData::from([
            'body' => '@Frank can you fix the export?',
            'mentioned_user_emails' => [$fixture['agent']->user->email],
        ]));
        $asking = askingRun($fixture, agentRuns($fixture)->where('comment_id', $tag->id)->sole());
        askQuestion($fixture);
        endAskingRun($fixture, $asking['attempt']);

        replyToQuestion($fixture, $fixture['user']);

        $resumed = agentRuns($fixture)->whereKeyNot($asking['run']->id)->sole();
        expect($resumed->comment_id)->toBe(TaskComment::query()->where('body', 'Yes, include them.')->where('task_id', $fixture['task']->id)->value('id'));
    });

    it('forgets a question whose comment was deleted', function (): void {
        $fixture = codingAgentFixture();
        askingRun($fixture);
        askQuestion($fixture);

        app(DeleteTaskComment::class)->handle(TaskComment::query()->where('task_id', $fixture['task']->id)->sole());

        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
        expect(app(GetTaskAgentPanel::class)->handle($fixture['user'], $fixture['task'])->agent_states)->toBe([]);
    });
});

describe('who else may ask', function (): void {
    it('never lets a routine\'s run ask', function (): void {
        $run = AiRun::factory()->make(['task_id' => 1, 'routine_id' => 1, 'agent_snapshot' => ['name' => 'Frank', 'kind' => 'coding']]);

        expect($run->toolMode(GatewayTool::AskOnTask))->toBe(RoutinePermission::Off);
        expect($run->fill(['routine_id' => null])->toolMode(GatewayTool::AskOnTask))->toBe(RoutinePermission::DoIt);
    });

    it('keeps a waiting lane for coding agents only', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::General);
        Status::factory()->for($fixture['set'])->create(['key' => 'waiting', 'sort_order' => 2]);

        saveAgentLanes($fixture, $fixture['agent'], ['waiting_status_key' => 'waiting']);

        expect(AgentLaneRule::query()->where('agent_id', $fixture['agent']->id)->sole()->waiting_status_key)->toBeNull();
    });
});
