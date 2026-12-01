<?php

use App\Actions\AgentQuestion\AskOnTask;
use App\Actions\AgentQuestion\Data\AskOnTaskData;
use App\Actions\AgentQuestion\Helpers\ResumeAskedAgent;
use App\Enums\AgentRunStatus;
use App\Enums\TaskCommentAgentKind;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\TaskComment;

/**
 * Frank's finished coding run on the fixture's task, after he asked this question on it.
 *
 * @param  array<string, mixed>  $fixture
 */
function askedDirectly(array $fixture, string $question = 'Archived too?'): TaskComment
{
    $run = startCodingRun($fixture);
    $comment = app(AskOnTask::class)->handle($run, $fixture['user'], $fixture['agent']->user, $fixture['task'], AskOnTaskData::from(['question' => $question]));
    $run->update(['status' => AgentRunStatus::Succeeded]);

    return $comment;
}

describe('AskOnTask action', function (): void {
    it('posts a question comment and waits once per run, replacing the agent\'s earlier question', function (): void {
        $fixture = codingAgentFixture();
        askedDirectly($fixture, 'First?');
        $second = askedDirectly($fixture, 'Second?');

        expect($second->agent_kind)->toBe(TaskCommentAgentKind::Question);
        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->sole()->comment_id)->toBe($second->id);

        $run = AiRun::query()->where('asked_comment_id', $second->id)->sole();
        expectValidationError(fn () => app(AskOnTask::class)->handle($run, $fixture['user'], $fixture['agent']->user, $fixture['task'], AskOnTaskData::from(['question' => 'Again?'])), 'question');
    });
});

describe('ResumeAskedAgent helper', function (): void {
    it('ignores top-level comments and agents\' comments', function (): void {
        $fixture = codingAgentFixture();
        $question = askedDirectly($fixture);
        $topLevel = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['user']->id]);
        $byAgent = TaskComment::factory()->create(['task_id' => $fixture['task']->id, 'user_id' => $fixture['agent']->user_id, 'parent_id' => $question->id]);

        app(ResumeAskedAgent::class)->handle($fixture['user'], $fixture['task'], $topLevel, collect());
        app(ResumeAskedAgent::class)->handle($fixture['agent']->user, $fixture['task'], $byAgent, collect());

        expect(AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->exists())->toBeTrue();
        expect(agentRuns($fixture)->count())->toBe(1);
    });
});
