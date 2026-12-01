<?php

use App\Actions\Repository\CreateRepository;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Actions\Repository\DeleteRepository;
use App\Actions\Repository\ListRepositories;
use App\Actions\Repository\UpdateRepository;
use App\Models\AiRepository;
use App\Models\ContainerRepository;
use App\Models\Task;
use App\Models\TaskPullRequest;

describe('CreateRepository action', function (): void {
    it('adds a repository with a default remote and branch', function (): void {
        $fixture = stackFixture();

        $result = app(CreateRepository::class)->handle($fixture['admin'], UpsertRepositoryData::from(['name' => ' acme/web ']));

        expect($result->name)->toBe('acme/web')
            ->and($result->remote_url)->toBe('https://github.com/acme/web.git')
            ->and($result->default_branch)->toBe('main')
            ->and($result->setup_commands)->toBe([])
            ->and($result->test_commands)->toBe([]);

        expect($result->custom_remote_url)->toBeNull();

        $repository = AiRepository::query()->withoutGlobalScope('stack')->where('public_id', $result->public_id)->sole();
        expect($repository->stack_id)->toBe($fixture['stack']->id)
            ->and($repository->created_by)->toBe($fixture['admin']->id)
            ->and($repository->remote_url)->toBeNull()
            ->and($repository->cloneUrl())->toBe('https://github.com/acme/web.git');
    });

    it('keeps the given remote, branch and commands, without blank lines', function (): void {
        $fixture = stackFixture();

        $result = app(CreateRepository::class)->handle($fixture['admin'], UpsertRepositoryData::from([
            'name' => 'acme/api',
            'remote_url' => 'git@github.com:acme/api.git',
            'default_branch' => 'develop',
            'setup_commands' => ['composer install', '', '  ', ' npm ci '],
            'test_commands' => [null, 'php artisan test'],
        ]));

        expect($result->remote_url)->toBe('git@github.com:acme/api.git')
            ->and($result->custom_remote_url)->toBe('git@github.com:acme/api.git')
            ->and($result->default_branch)->toBe('develop')
            ->and($result->setup_commands)->toBe(['composer install', 'npm ci'])
            ->and($result->test_commands)->toBe(['php artisan test']);

        $repository = AiRepository::query()->withoutGlobalScope('stack')->where('public_id', $result->public_id)->sole();
        expect($repository->setup_commands)->toBe(['composer install', 'npm ci']);
    });

    it('rejects a name that is not owner/repo', function (string $name): void {
        expectValidationError(fn () => UpsertRepositoryData::validate(['name' => $name]), 'name');
    })->with([
        'no owner' => 'web',
        'a URL' => 'https://github.com/acme/web',
        'three parts' => 'acme/web/extra',
        'spaces' => 'acme/my web',
        'blank' => '',
        'a dot as the repository' => 'acme/.',
        'two dots as the repository' => 'acme/..',
        'an owner starting with a dash' => '-acme/web',
    ]);

    it('accepts repositories whose names contain dots', function (string $name): void {
        expect(UpsertRepositoryData::validate(['name' => $name])['name'])->toBe($name);
    })->with(['acme/web.site', 'acme/.github', 'acme/...']);

    it('rejects an unsafe default branch', function (string $branch): void {
        expectValidationError(fn () => UpsertRepositoryData::validate(['name' => 'acme/web', 'default_branch' => $branch]), 'default_branch');
    })->with([
        'a leading dash' => '-delete',
        'two dots' => 'feature..main',
        'a reflog reference' => 'main@{1}',
        'a lock suffix' => 'main.lock',
        'a space' => 'my branch',
        'a leading dot' => '.hidden',
        'a trailing slash' => 'feature/',
        'a colon' => 'a:b',
        'only an at sign' => '@',
    ]);

    it('accepts an ordinary default branch', function (string $branch): void {
        expect(UpsertRepositoryData::validate(['name' => 'acme/web', 'default_branch' => $branch])['default_branch'])->toBe($branch);
    })->with(['main', 'release/2026.11', 'feature/login-form', 'v1.2.3']);

    it('rejects a remote that is not GitHub, or whose host could be read as an option', function (string $remote): void {
        expectValidationError(fn () => UpsertRepositoryData::validate(['name' => 'acme/web', 'remote_url' => $remote]), 'remote_url');
    })->with([
        'another host' => 'https://gitlab.com/acme/web.git',
        'a host starting with a dash' => 'ssh://-oProxyCommand=evil/acme/web',
        'scp style with a dash host' => 'git@-oProxyCommand=evil:acme/web.git',
        'plain http' => 'http://github.com/acme/web.git',
        'a file path' => '/srv/repos/web.git',
        'two dots with .git' => 'https://github.com/acme/...git',
        'two dots as the repository' => 'https://github.com/acme/..',
        'a lookalike host' => 'https://github.com.evil.test/acme/web.git',
    ]);

    it('accepts GitHub remotes over HTTPS and SSH', function (string $remote): void {
        expect(UpsertRepositoryData::validate(['name' => 'acme/web', 'remote_url' => $remote])['remote_url'])->toBe($remote);
    })->with(['https://github.com/acme/web.git', 'https://github.com/acme/web', 'git@github.com:acme/web.git']);

    it('rejects a second repository with the same name in any case', function (): void {
        $fixture = stackFixture();
        AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Acme/Web']);

        expectValidationError(
            fn () => app(CreateRepository::class)->handle($fixture['admin'], UpsertRepositoryData::from(['name' => 'acme/web'])),
            'name',
        );

        expect(AiRepository::query()->withoutGlobalScope('stack')->where('stack_id', $fixture['stack']->id)->count())->toBe(1);
    });

    it('allows the same name in another stack', function (): void {
        $fixture = stackFixture();
        AiRepository::factory()->create(['name' => 'acme/web']);

        $result = app(CreateRepository::class)->handle($fixture['admin'], UpsertRepositoryData::from(['name' => 'acme/web']));

        expect($result->name)->toBe('acme/web');
    });
});

describe('UpdateRepository action', function (): void {
    it('changes the name, remote, branch and commands', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);

        $result = app(UpdateRepository::class)->handle($repository, UpsertRepositoryData::from([
            'name' => 'acme/site',
            'default_branch' => 'trunk',
            'setup_commands' => ['npm ci', ''],
            'test_commands' => ['npm test'],
        ]));

        expect($result->name)->toBe('acme/site')
            ->and($result->remote_url)->toBe('https://github.com/acme/site.git')
            ->and($result->custom_remote_url)->toBeNull()
            ->and($result->default_branch)->toBe('trunk');

        expect($repository->fresh())
            ->name->toBe('acme/site')
            ->setup_commands->toBe(['npm ci'])
            ->test_commands->toBe(['npm test']);
    });

    it('clears a custom remote when it is left out', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web', 'remote_url' => 'git@github.com:acme/web.git']);

        $result = app(UpdateRepository::class)->handle($repository, UpsertRepositoryData::from(['name' => 'acme/web']));

        expect($result->custom_remote_url)->toBeNull()
            ->and($result->remote_url)->toBe('https://github.com/acme/web.git')
            ->and($repository->fresh()->remote_url)->toBeNull();
    });

    it('lets a repository keep its own name in another case', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);

        $result = app(UpdateRepository::class)->handle($repository, UpsertRepositoryData::from(['name' => 'Acme/Web']));

        expect($result->name)->toBe('Acme/Web');
    });

    it('rejects the name of another repository in the stack', function (): void {
        $fixture = stackFixture();
        AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/api']);
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);

        expectValidationError(
            fn () => app(UpdateRepository::class)->handle($repository, UpsertRepositoryData::from(['name' => 'ACME/api'])),
            'name',
        );

        expect($repository->fresh()->name)->toBe('acme/web');
    });
});

describe('DeleteRepository action', function (): void {
    it('removes the repository and its links but keeps pull requests unlinked', function (): void {
        $fixture = taskFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        ContainerRepository::factory()->create(['container_id' => $fixture['container']->id, 'repository_id' => $repository->id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $pullRequest = TaskPullRequest::factory()->create(['task_id' => $task->id, 'repository_id' => $repository->id]);

        app(DeleteRepository::class)->handle($repository);

        expect(AiRepository::query()->withoutGlobalScope('stack')->whereKey($repository->id)->exists())->toBeFalse()
            ->and(ContainerRepository::query()->where('repository_id', $repository->id)->exists())->toBeFalse()
            ->and($pullRequest->fresh())->not->toBeNull()
            ->and($pullRequest->fresh()->repository_id)->toBeNull();
    });
});

describe('ListRepositories action', function (): void {
    it('lists only the actor stack repositories by name with their containers', function (): void {
        $fixture = stackFixture();
        $web = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);
        AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/api']);
        AiRepository::factory()->create(['name' => 'other/repo']);
        ContainerRepository::factory()->create(['container_id' => $fixture['container']->id, 'repository_id' => $web->id]);

        $result = app(ListRepositories::class)->handle($fixture['admin']);

        expect($result->pluck('name')->all())->toBe(['acme/api', 'acme/web'])
            ->and(collect($result[1]->containers)->pluck('public_id')->all())->toBe([$fixture['container']->public_id])
            ->and($result[0]->containers)->toBe([]);
    });
});
