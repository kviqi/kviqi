<?php

use App\Models\AiRepository;
use App\Models\ContainerRepository;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

describe('repositories over the API', function (): void {
    it('lets a stack admin add, list, update and delete a repository', function (): void {
        $fixture = stackFixture();
        Sanctum::actingAs($fixture['admin'], ['*']);

        $publicId = $this->postJson(route('api.repositories.store'), [
            'name' => 'acme/web',
            'setup_commands' => ['npm ci', ''],
        ])
            ->assertSuccessful()
            ->assertJsonPath('remote_url', 'https://github.com/acme/web.git')
            ->assertJsonPath('custom_remote_url', null)
            ->assertJsonPath('default_branch', 'main')
            ->assertJsonPath('setup_commands', ['npm ci'])
            ->json('public_id');

        $this->getJson(route('api.repositories.index'))
            ->assertSuccessful()
            ->assertJsonPath('0.public_id', $publicId);

        $this->putJson(route('api.repositories.update', $publicId), ['name' => 'acme/site'])
            ->assertSuccessful()
            ->assertJsonPath('name', 'acme/site');

        $this->deleteJson(route('api.repositories.destroy', $publicId))->assertNoContent();

        expect(AiRepository::query()->withoutGlobalScope('stack')->where('public_id', $publicId)->exists())->toBeFalse();
    });

    it('answers 422 for an invalid or repeated name', function (): void {
        $fixture = stackFixture();
        AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);
        Sanctum::actingAs($fixture['admin'], ['*']);

        $this->postJson(route('api.repositories.store'), ['name' => 'not a repo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
        $this->postJson(route('api.repositories.store'), ['name' => 'ACME/web'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    });

    it('forbids members from managing repositories', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->getJson(route('api.repositories.index'))->assertForbidden();
        $this->postJson(route('api.repositories.store'), ['name' => 'acme/api'])->assertForbidden();
        $this->putJson(route('api.repositories.update', $repository), ['name' => 'acme/site'])->assertForbidden();
        $this->deleteJson(route('api.repositories.destroy', $repository))->assertForbidden();

        expect($repository->fresh()->name)->toBe('acme/web');
    });

    it('lets a platform admin manage another stack repository', function (): void {
        $repository = AiRepository::factory()->create(['name' => 'acme/web']);
        Sanctum::actingAs(User::factory()->admin()->create(), ['*']);

        $this->putJson(route('api.repositories.update', $repository), ['name' => 'acme/site'])->assertSuccessful();
    });

    it('hides another stack repository from its admins', function (): void {
        $fixture = stackFixture();
        $foreign = AiRepository::factory()->create(['name' => 'other/repo']);
        Sanctum::actingAs($fixture['admin'], ['*']);

        $this->putJson(route('api.repositories.update', $foreign), ['name' => 'other/renamed'])->assertNotFound();
        $this->deleteJson(route('api.repositories.destroy', $foreign))->assertNotFound();

        expect(AiRepository::query()->withoutGlobalScope('stack')->find($foreign->id)->name)->toBe('other/repo');
    });
});

describe('linking a repository to a container', function (): void {
    it('lets a member who can update the container link, show and unlink', function (): void {
        $fixture = stackFixture();
        $first = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        $second = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($fixture['member']);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->putJson(route('api.containers.repository.link', $fixture['container']), ['repository_public_id' => $first->public_id])
            ->assertSuccessful()
            ->assertJsonPath('repository.public_id', $first->public_id);
        $this->putJson(route('api.containers.repository.link', $fixture['container']), ['repository_public_id' => $second->public_id])
            ->assertSuccessful()
            ->assertJsonPath('repository.public_id', $second->public_id);
        $this->getJson(route('api.containers.repository.show', $fixture['container']))
            ->assertSuccessful()
            ->assertJsonPath('repository.public_id', $second->public_id);

        expect(ContainerRepository::query()->where('container_id', $fixture['container']->id)->pluck('repository_id')->all())->toBe([$second->id]);

        $this->deleteJson(route('api.containers.repository.unlink', $fixture['container']))
            ->assertSuccessful()
            ->assertJsonPath('repository', null);
    });

    it('answers 422 for a repository of another stack', function (): void {
        $fixture = stackFixture();
        $foreign = AiRepository::factory()->create();
        Sanctum::actingAs($fixture['admin'], ['*']);

        $this->putJson(route('api.containers.repository.link', $fixture['container']), ['repository_public_id' => $foreign->public_id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('repository_public_id');
    });

    it('hides the container from people who cannot see it', function (Closure $outsider): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        Sanctum::actingAs($outsider($fixture), ['*']);

        $this->putJson(route('api.containers.repository.link', $fixture['container']), ['repository_public_id' => $repository->public_id])
            ->assertNotFound();

        $this->deleteJson(route('api.containers.repository.unlink', $fixture['container']))->assertNotFound();

        expect($fixture['container']->repositoryLink()->exists())->toBeFalse();
    })->with([
        'an admin of another stack' => [fn (array $fixture): User => stackFixture()['admin']],
        'a member not invited to the container' => [fn (array $fixture): User => $fixture['member']],
    ]);

    it('links and unlinks from the container settings page', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($fixture['member']);
        $settingsPage = route('containers.settings.repository', $fixture['container']);

        $this->actingAs($fixture['member'])
            ->from($settingsPage)
            ->put(route('containers.repository.link', $fixture['container']), ['repository_public_id' => $repository->public_id])
            ->assertRedirect($settingsPage);
        expect($fixture['container']->repositoryLink()->value('repository_id'))->toBe($repository->id);

        $this->actingAs($fixture['member'])
            ->from($settingsPage)
            ->delete(route('containers.repository.unlink', $fixture['container']))
            ->assertRedirect($settingsPage);
        expect($fixture['container']->repositoryLink()->exists())->toBeFalse();
    });
});

describe('repositories on the web', function (): void {
    it('forbids members from the repositories page and form', function (): void {
        $fixture = stackFixture();

        $this->actingAs($fixture['member'])->get(route('repositories.index'))->assertForbidden();
        $this->actingAs($fixture['member'])->post(route('repositories.store'), ['name' => 'acme/web'])->assertForbidden();

        expect(AiRepository::query()->withoutGlobalScope('stack')->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('lets a stack admin add a repository from the form', function (): void {
        $fixture = stackFixture();

        $this->actingAs($fixture['admin'])
            ->from(route('repositories.index'))
            ->post(route('repositories.store'), ['name' => 'acme/web', 'test_commands' => ['php artisan test']])
            ->assertRedirect(route('repositories.index'))
            ->assertSessionHasNoErrors();

        expect(AiRepository::query()->withoutGlobalScope('stack')->where('stack_id', $fixture['stack']->id)->sole()->test_commands)->toBe(['php artisan test']);
    });
});
