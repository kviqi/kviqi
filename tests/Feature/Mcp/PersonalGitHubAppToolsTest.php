<?php

use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\DisconnectGitHubApp;
use App\Mcp\Tools\Personal\GetGitHubApp;
use App\Models\StackGitHubApp;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

describe('GitHub App tools on the personal MCP server', function (): void {
    it('shows a stack admin the app and where it is installed, never its key', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id, 'slug' => 'kviqi-agent']);
        Http::fake(['api.github.com/app/installations*' => Http::response([['account' => ['login' => 'acme'], 'repository_selection' => 'all']])]);

        PersonalServer::actingAs($fixture['admin'])
            ->tool(GetGitHubApp::class)
            ->assertOk()
            ->assertSee('kviqi-agent[bot]')
            ->assertSee('acme')
            ->assertDontSee('PRIVATE KEY');
    });

    it('says when the stack has no app', function (): void {
        $fixture = stackFixture();

        PersonalServer::actingAs($fixture['admin'])
            ->tool(GetGitHubApp::class)
            ->assertOk()
            ->assertStructuredContent(['app' => null]);
    });

    it('disconnects the app for a stack admin', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id]);

        PersonalServer::actingAs($fixture['admin'])->tool(DisconnectGitHubApp::class)->assertOk();

        expect(StackGitHubApp::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('is not there for a member', function (): void {
        $fixture = stackFixture();
        StackGitHubApp::factory()->create(['stack_id' => $fixture['stack']->id]);

        PersonalServer::actingAs($fixture['member'])->tool(GetGitHubApp::class)->assertNotRegistered();
        PersonalServer::actingAs($fixture['member'])->tool(DisconnectGitHubApp::class)->assertNotRegistered();

        expect(StackGitHubApp::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeTrue();
    });
});
