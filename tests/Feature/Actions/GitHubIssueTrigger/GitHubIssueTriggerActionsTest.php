<?php

use App\Actions\GitHubIssueTrigger\CreateGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\Data\CreateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\Data\UpdateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\DeleteGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\ListGitHubIssueTriggerEvents;
use App\Actions\GitHubIssueTrigger\ListGitHubIssueTriggers;
use App\Actions\GitHubIssueTrigger\RotateRepositoryWebhookSecret;
use App\Actions\GitHubIssueTrigger\UpdateGitHubIssueTrigger;
use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\AiRuntime;
use App\Models\Container;
use App\Models\ContainerRepository;
use App\Models\GitHubIssueTrigger;
use App\Models\GitHubIssueTriggerEvent;
use App\Models\SprintSeries;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * @return array<string, mixed>
 */
function issueTriggerAdminFixture(): array
{
    $fixture = stackFixture();
    $fixture['open'] = Status::factory()->for($fixture['set'])->open()->create(['key' => 'todo', 'name' => 'Todo', 'sort_order' => 0]);
    $fixture['repository'] = AiRepository::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'name' => 'acme/web',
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

describe('CreateGitHubIssueTrigger action', function (): void {
    it('creates a trigger and generates an encrypted repository webhook secret once', function (): void {
        $fixture = issueTriggerAdminFixture();

        $created = app(CreateGitHubIssueTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubIssueTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'label' => ' Kviqi ',
                'max_runs_per_hour' => 5,
            ]),
        );

        expect($created->trigger->label)->toBe('Kviqi')
            ->and($created->trigger->max_runs_per_hour)->toBe(5)
            ->and($created->trigger->enabled)->toBeTrue()
            ->and($created->trigger->has_webhook_secret)->toBeTrue()
            ->and($created->webhook_secret)->not->toBeNull()
            ->and($created->webhook_url)->toContain($fixture['repository']->public_id);

        $rawSecret = DB::table('ai_repositories')->where('id', $fixture['repository']->id)->value('webhook_secret');
        expect($rawSecret)->not->toBe($created->webhook_secret)
            ->and(Crypt::decryptString($rawSecret))->toBe($created->webhook_secret);

        $second = app(CreateGitHubIssueTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubIssueTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'label' => 'bugfix',
            ]),
        );

        expect($second->webhook_secret)->toBeNull();
    });

    it('rejects duplicate labels on the same repository regardless of case', function (): void {
        $fixture = issueTriggerAdminFixture();

        app(CreateGitHubIssueTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubIssueTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'label' => 'kviqi',
            ]),
        );

        expectValidationError(
            fn () => app(CreateGitHubIssueTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubIssueTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $fixture['karl']->public_id,
                    'label' => 'KVIQI',
                ]),
            ),
            'label',
        );
    });

    it('rejects a container not linked to the repository', function (): void {
        $fixture = issueTriggerAdminFixture();
        $unlinked = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);

        expectValidationError(
            fn () => app(CreateGitHubIssueTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubIssueTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $unlinked->public_id,
                    'agent_public_id' => $fixture['karl']->public_id,
                    'label' => 'kviqi',
                ]),
            ),
            'container_public_id',
        );
    });

    it('rejects a sprint whose own repository link points elsewhere even if a sibling sprint links this repository', function (): void {
        $fixture = issueTriggerAdminFixture();
        $otherRepo = AiRepository::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'name' => 'acme/other',
        ]);
        $series = SprintSeries::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $siblingSprint = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
        ]);
        $targetSprint = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
        ]);

        ContainerRepository::factory()->create([
            'container_id' => $siblingSprint->id,
            'repository_id' => $fixture['repository']->id,
        ]);
        ContainerRepository::factory()->create([
            'container_id' => $targetSprint->id,
            'repository_id' => $otherRepo->id,
        ]);

        expectValidationError(
            fn () => app(CreateGitHubIssueTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubIssueTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $targetSprint->public_id,
                    'agent_public_id' => $fixture['karl']->public_id,
                    'label' => 'kviqi',
                ]),
            ),
            'container_public_id',
        );
    });

    it('rejects code review agents and validates rate limit bounds', function (): void {
        $fixture = issueTriggerAdminFixture();

        expectValidationError(
            fn () => app(CreateGitHubIssueTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubIssueTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $fixture['rune']->public_id,
                    'label' => 'kviqi',
                ]),
            ),
            'agent_public_id',
        );

        expectValidationError(
            fn () => CreateGitHubIssueTriggerData::validate([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'label' => 'kviqi',
                'max_runs_per_hour' => 0,
            ]),
            'max_runs_per_hour',
        );
    });
});

describe('Update, delete, list and rotate secret actions', function (): void {
    it('updates, lists, rotates secret, and deletes a trigger cleanly', function (): void {
        $fixture = issueTriggerAdminFixture();

        $created = app(CreateGitHubIssueTrigger::class)->handle(
            $fixture['admin'],
            CreateGitHubIssueTriggerData::from([
                'repository_public_id' => $fixture['repository']->public_id,
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'label' => 'kviqi',
                'max_runs_per_hour' => 8,
            ]),
        );

        $trigger = GitHubIssueTrigger::query()->withoutGlobalScope('stack')->where('public_id', $created->trigger->public_id)->sole();

        $updated = app(UpdateGitHubIssueTrigger::class)->handle(
            $fixture['admin'],
            $trigger,
            UpdateGitHubIssueTriggerData::from([
                'container_public_id' => $fixture['container']->public_id,
                'agent_public_id' => $fixture['karl']->public_id,
                'label' => 'auto-fix',
                'max_runs_per_hour' => 3,
                'enabled' => false,
            ]),
        );

        expect($updated->label)->toBe('auto-fix')
            ->and($updated->max_runs_per_hour)->toBe(3)
            ->and($updated->enabled)->toBeFalse();

        $listed = app(ListGitHubIssueTriggers::class)->handle($fixture['admin']);
        expect($listed)->toHaveCount(1)
            ->and($listed->first()->public_id)->toBe($trigger->public_id);

        $availableAgents = app(ListGitHubIssueTriggers::class)->availableAgents($fixture['admin']);
        expect($availableAgents->pluck('public_id')->all())->toBe([$fixture['karl']->public_id]);

        $rotated = app(RotateRepositoryWebhookSecret::class)->handle($fixture['repository']);
        expect($rotated->webhook_secret)->not->toBe($created->webhook_secret)
            ->and($fixture['repository']->fresh()->webhook_secret)->toBe($rotated->webhook_secret);

        GitHubIssueTriggerEvent::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'trigger_id' => $trigger->id,
            'repository_id' => $fixture['repository']->id,
        ]);

        expect(app(ListGitHubIssueTriggerEvents::class)->forTrigger($trigger))->toHaveCount(1);

        app(DeleteGitHubIssueTrigger::class)->handle($trigger);

        expect(GitHubIssueTrigger::query()->withoutGlobalScope('stack')->whereKey($trigger->id)->exists())->toBeFalse()
            ->and(GitHubIssueTriggerEvent::query()->withoutGlobalScope('stack')->where('trigger_id', $trigger->id)->exists())->toBeFalse();
    });

    it('rejects assigning another person\'s private agent', function (): void {
        $fixture = issueTriggerAdminFixture();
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
            fn () => app(CreateGitHubIssueTrigger::class)->handle(
                $fixture['admin'],
                CreateGitHubIssueTriggerData::from([
                    'repository_public_id' => $fixture['repository']->public_id,
                    'container_public_id' => $fixture['container']->public_id,
                    'agent_public_id' => $privateAgent->public_id,
                    'label' => 'kviqi',
                ]),
            ),
            'agent_public_id',
        );
    });
});
