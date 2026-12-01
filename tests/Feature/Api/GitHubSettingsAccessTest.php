<?php

use App\Models\AiRepository;
use App\Models\StackGitHubSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    config(['inertia.ssr.enabled' => false]);
    Http::preventStrayRequests();
});

describe('GitHub token over the API', function (): void {
    it('lets a stack admin save a token without ever sending it back', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => Http::response(['login' => 'octocat'])]);
        Sanctum::actingAs($fixture['admin'], ['*']);

        $saved = $this->putJson(route('api.github-settings.update'), ['token' => 'github_pat_secret'])
            ->assertSuccessful()
            ->assertJsonPath('has_token', true)
            ->assertJsonPath('token_login', 'octocat')
            ->assertJsonMissingPath('token');
        $shown = $this->getJson(route('api.github-settings.show'))
            ->assertSuccessful()
            ->assertJsonPath('has_token', true);

        expect($saved->getContent())->not->toContain('github_pat_secret')
            ->and($shown->getContent())->not->toContain('github_pat_secret');
    });

    it('answers 422 on token for a token GitHub refuses', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => Http::response(['message' => 'Bad credentials'], 401)]);
        Sanctum::actingAs($fixture['admin'], ['*']);

        $this->putJson(route('api.github-settings.update'), ['token' => 'github_pat_bad'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('lets a stack admin clear the token', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        Sanctum::actingAs($fixture['admin'], ['*']);

        $this->deleteJson(route('api.github-settings.destroy'))
            ->assertSuccessful()
            ->assertJsonPath('has_token', false);

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('forbids members from reading or changing the token', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->getJson(route('api.github-settings.show'))->assertForbidden();
        $this->putJson(route('api.github-settings.update'), ['token' => 'github_pat_member'])->assertForbidden();
        $this->deleteJson(route('api.github-settings.destroy'))->assertForbidden();

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->first()->token)->toBe('github_pat_test_token');
        Http::assertNothingSent();
    });

    it('requires a signed-in user', function (): void {
        $this->getJson(route('api.github-settings.show'))->assertUnauthorized();
    });

    it('lists the token repositories for a stack admin', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        Http::fake(['api.github.com/user/repos*' => Http::response([
            ['full_name' => 'acme/app', 'default_branch' => 'main', 'private' => true, 'archived' => false],
        ])]);
        Sanctum::actingAs($fixture['admin'], ['*']);

        $this->getJson(route('api.repositories.github'))
            ->assertSuccessful()
            ->assertExactJson([['name' => 'acme/app', 'default_branch' => 'main', 'private' => true]]);
    });

    it('forbids members from listing the token repositories', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->getJson(route('api.repositories.github'))->assertForbidden();

        Http::assertNothingSent();
    });
});

describe('GitHub token on the web', function (): void {
    it('keeps the token out of the GitHub and repositories pages', function (string $routeName): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);

        $response = $this->withoutVite()->actingAs($fixture['admin'])->get(route($routeName))->assertOk();

        expect($response->getContent())->not->toContain('github_pat_test_token');
        $response->assertInertia(fn (Assert $page) => $page
            ->where($routeName === 'github-settings.edit' ? 'settings.has_token' : 'github.has_token', true)
            ->where($routeName === 'github-settings.edit' ? 'settings.token_login' : 'github.token_login', 'octocat'));
    })->with(['github-settings.edit', 'repositories.index']);

    it('saves a token from the settings form', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => Http::response(['login' => 'octocat'])]);

        $this->actingAs($fixture['admin'])
            ->from(route('github-settings.edit'))
            ->put(route('github-settings.update'), ['token' => 'github_pat_secret'])
            ->assertRedirect(route('github-settings.edit'))
            ->assertSessionHasNoErrors();

        expect(StackGitHubSetting::query()->where('stack_id', $fixture['stack']->id)->first()->token)->toBe('github_pat_secret');
    });

    it('shows a refused token as a form error', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => Http::response([], 401)]);

        $this->actingAs($fixture['admin'])
            ->from(route('github-settings.edit'))
            ->put(route('github-settings.update'), ['token' => 'github_pat_bad'])
            ->assertSessionHasErrors('token');
    });

    it('does not keep a refused token in the session', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.github.com/user' => Http::response([], 401)]);

        $this->actingAs($fixture['admin'])
            ->from(route('github-settings.edit'))
            ->put(route('github-settings.update'), ['token' => 'github_pat_bad'])
            ->assertSessionHasErrors('token')
            ->assertSessionMissing('_old_input.token');

        expect(json_encode(session()->all()))->not->toContain('github_pat_bad');
    });

    it('renders the GitHub page when the stored token cannot be decrypted', function (): void {
        $fixture = stackFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);

        $this->withoutVite()->actingAs($fixture['admin'])
            ->get(route('github-settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('stack-settings/github')
                ->where('settings.has_token', false)
                ->where('settings.token_unreadable', true));
    });

    it('forbids members from the GitHub page', function (): void {
        $fixture = stackFixture();

        $this->actingAs($fixture['member'])->get(route('github-settings.edit'))->assertForbidden();
        $this->actingAs($fixture['member'])->delete(route('github-settings.destroy'))->assertForbidden();
    });
});
