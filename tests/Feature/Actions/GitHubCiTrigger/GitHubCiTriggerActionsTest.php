<?php

use App\Actions\GitHubCiTrigger\CreateGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\Data\CreateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\Data\UpdateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\DeleteGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\ListGitHubCiTriggerEvents;
use App\Actions\GitHubCiTrigger\ListGitHubCiTriggers;
use App\Actions\GitHubCiTrigger\UpdateGitHubCiTrigger;
use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\AiRuntime;
use App\Models\Container;
use App\Models\ContainerRepository;
use App\Models\GitHubCiTrigger;
use App\Models\GitHubCiTriggerEvent;
use App\Models\SprintSeries;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * @return array<string, mixed>
 */
function ciTriggerAdminFixture(): array
{
    $fixture = stackFixture();
    $fixture['open'] = Status::factory()->for($fixture['set'])->open()->create(['key' => 'todo', 'name' => 'Todo', 'sort_order' => 0]);
    $fixture['repository'] = AiRepository::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'name' => 'acme/web',
        'default_branch' => 'main',
    ]);
    ContainerRepository::factory()->create([
        'container_id' => $fixture['container']->id,
        'repository_id' => $fixture['repository']->id,
    ]);

    $fixture['runtime'] = AiRuntime::factory()->shared()->create([
        'stack_id' => $fixture['stack']->id,
        'owner_user_id' => $fixture['admin']->id,
    ]);
    $fixture['karl'] = AiAgent::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'owner_user_id' => null,
        'runtime_id' => $fixture['runtime']->id,
        'tool' => 'pretend',
        'kind' => AgentKind::Coding,
        'name' => 'Karl Koder',
        'plan_first' => true,
    ]);
    $fixture['rune'] = AiAgent::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'owner_user_id' => null,
        'runtime_id' => $fixture['runtime']->id,
        'tool' => 'pretend',
        'kind' => AgentKind::CodeReview,
        'name' => 'Rune Reviewer',
    ]);

    return $fixture;
}

describe('CreateGitHubCiTrigger action', function (): void {
    it('creates a CI trigger defaulting to the repository default branch and generates the webhook secret once', function (): void {
        $fixture = ciTriggerAdminFixture();

        $created = app(CreateGitHubCiTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubCiTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'max_runs_per_hour' => 4,
            ]),
        );

        expect($created->trigger->branch)->toBe('main')
            ->and($created->trigger->workflow_name)->toBeNull()
            ->and($created->trigger->max_runs_per_hour)->toBe(4)
            ->and($created->trigger->enabled)->toBeTrue()
            ->and($created->trigger->has_webhook_secret)->toBeTrue()
            ->and($created->webhook_secret)->not->toBeNull();

        $rawSecret = DB::table('ai_repositories')->where('id', $fixture['repository']->id)->value('webhook_secret');
        expect($rawSecret)->not->toBe($created->webhook_secret)
            ->and(Crypt::decryptString($rawSecret))->toBe($created->webhook_secret);

        $second = app(CreateGitHubCiTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubCiTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'branch' => 'main',
                'workflow_name' => 'CI',
            ]),
        );

        expect($second->webhook_secret)->toBeNull()
            ->and($second->trigger->workflow_name)->toBe('CI');
    });

    it('rejects duplicate branch and workflow rules (both wildcard and case-insensitive names)', function (): void {
        $fixture = ciTriggerAdminFixture();

        app(CreateGitHubCiTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubCiTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'branch' => 'main',
            ]),
        );

        expectValidationError(
            fn () => app(CreateGitHubCiTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubCiTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $fixture['karl']->public_id,
                    'branch' => 'main',
                    'workflow_name' => '   ',
                ]),
            ),
            'workflow_name',
        );

        app(CreateGitHubCiTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubCiTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'branch' => 'main',
                'workflow_name' => 'Tests',
            ]),
        );

        expectValidationError(
            fn () => app(CreateGitHubCiTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubCiTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $fixture['karl']->public_id,
                    'branch' => 'main',
                    'workflow_name' => 'TESTS',
                ]),
            ),
            'workflow_name',
        );
    });

    it('rejects unlinked containers, sprint series resolving to another repo, code review agents, and invalid inputs', function (): void {
        $fixture = ciTriggerAdminFixture();
        $otherRepo = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/other']);
        $series = SprintSeries::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $siblingSprint = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id, 'sprint_series_id' => $series->id]);
        $targetSprint = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id, 'sprint_series_id' => $series->id]);
        ContainerRepository::factory()->create(['container_id' => $siblingSprint->id, 'repository_id' => $fixture['repository']->id]);
        ContainerRepository::factory()->create(['container_id' => $targetSprint->id, 'repository_id' => $otherRepo->id]);

        expectValidationError(
            fn () => app(CreateGitHubCiTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubCiTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $targetSprint->public_id,
                    'agent_public_id' => $fixture['karl']->public_id,
                ]),
            ),
            'container_public_id',
        );

        expectValidationError(
            fn () => app(CreateGitHubCiTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubCiTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $fixture['rune']->public_id,
                ]),
            ),
            'agent_public_id',
        );

        expectValidationError(
            fn () => CreateGitHubCiTriggerData::validate([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'branch' => 'bad..branch',
            ]),
            'branch',
        );
    });
});

describe('Update, list, and delete CI trigger actions', function (): void {
    it('updates, lists, and deletes a CI trigger and cascades its events', function (): void {
        $fixture = ciTriggerAdminFixture();

        $created = app(CreateGitHubCiTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubCiTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'branch' => 'main',
                'workflow_name' => 'CI',
            ]),
        );

        $trigger = GitHubCiTrigger::query()->withoutGlobalScope('stack')->where('public_id', $created->trigger->public_id)->sole();

        $updated = app(UpdateGitHubCiTrigger::class)->handle(
            $fixture['admin'],
            $trigger,
            UpdateGitHubCiTriggerData::from([
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'branch' => 'release/1.0',
                'workflow_name' => null,
                'max_runs_per_hour' => 2,
                'enabled' => false,
            ]),
        );

        expect($updated->branch)->toBe('release/1.0')
            ->and($updated->workflow_name)->toBeNull()
            ->and($updated->max_runs_per_hour)->toBe(2)
            ->and($updated->enabled)->toBeFalse();

        expect(app(ListGitHubCiTriggers::class)->handle($fixture['admin']))->toHaveCount(1);

        GitHubCiTriggerEvent::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'trigger_id' => $trigger->id,
            'repository_id' => $fixture['repository']->id,
        ]);

        expect(app(ListGitHubCiTriggerEvents::class)->forTrigger($trigger))->toHaveCount(1);

        app(DeleteGitHubCiTrigger::class)->handle($trigger);

        expect(GitHubCiTrigger::query()->withoutGlobalScope('stack')->whereKey($trigger->id)->exists())->toBeFalse()
            ->and(GitHubCiTriggerEvent::query()->withoutGlobalScope('stack')->where('trigger_id', $trigger->id)->exists())->toBeFalse();
    });

    it('rejects assigning another person\'s private agent', function (): void {
        $fixture = ciTriggerAdminFixture();
        $otherMember = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $privateRuntime = AiRuntime::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'owner_user_id' => $otherMember->id,
            'is_shared' => false,
        ]);
        $privateAgent = AiAgent::factory()->ownedBy($otherMember, $privateRuntime)->create([
            'kind' => AgentKind::Coding,
        ]);

        expectValidationError(
            fn () => app(CreateGitHubCiTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubCiTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $privateAgent->public_id,
                ]),
            ),
            'agent_public_id',
        );
    });
});
