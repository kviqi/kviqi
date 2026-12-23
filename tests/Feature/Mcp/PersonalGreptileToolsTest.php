<?php

use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\SetGreptileMinimumScore;

describe('set_greptile_minimum_score on the personal MCP server', function (): void {
    it('sets the score for a stack admin', function (): void {
        $fixture = stackFixture();

        PersonalServer::actingAs($fixture['admin'])
            ->tool(SetGreptileMinimumScore::class, ['minimum_score' => 5])
            ->assertOk()
            ->assertStructuredContentPath('minimum_score', 5);

        expect($fixture['stack']->fresh()->greptile_minimum_score)->toBe(5);
    });

    it('refuses a score over 5', function (): void {
        $fixture = stackFixture();

        PersonalServer::actingAs($fixture['admin'])
            ->tool(SetGreptileMinimumScore::class, ['minimum_score' => 6])
            ->assertHasErrors();

        expect($fixture['stack']->fresh()->greptile_minimum_score)->toBe(3);
    });

    it('is not there for a member', function (): void {
        $fixture = stackFixture();

        PersonalServer::actingAs($fixture['member'])->tool(SetGreptileMinimumScore::class, ['minimum_score' => 5])->assertNotRegistered();
    });
});
