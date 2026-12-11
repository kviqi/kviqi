<?php

use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\GetNotificationSettings;
use App\Mcp\Tools\Personal\UpdateNotificationSettings;

describe('Personal MCP notification settings tools', function (): void {
    it('reads defaults and updates email notification settings for the signed-in person', function (): void {
        $fixture = stackFixture();
        $member = $fixture['member'];

        PersonalServer::actingAs($member)
            ->tool(GetNotificationSettings::class)
            ->assertOk()
            ->assertStructuredContentPath('email_assigned', false)
            ->assertStructuredContentPath('email_mentioned', false)
            ->assertStructuredContentPath('email_replied', false)
            ->assertStructuredContentPath('email_agent_waiting', false)
            ->assertStructuredContentPath('email_mode', 'batched');

        PersonalServer::actingAs($member)
            ->tool(UpdateNotificationSettings::class, [
                'email_mentioned' => true,
                'email_agent_waiting' => true,
                'email_mode' => 'daily_digest',
                'digest_hour' => 9,
                'digest_timezone' => 'Europe/Copenhagen',
            ])
            ->assertOk()
            ->assertStructuredContentPath('email_mentioned', true)
            ->assertStructuredContentPath('email_agent_waiting', true)
            ->assertStructuredContentPath('email_assigned', false)
            ->assertStructuredContentPath('email_mode', 'daily_digest')
            ->assertStructuredContentPath('digest_hour', 9)
            ->assertStructuredContentPath('digest_timezone', 'Europe/Copenhagen');

        // Another user's settings remain untouched.
        PersonalServer::actingAs($fixture['admin'])
            ->tool(GetNotificationSettings::class)
            ->assertOk()
            ->assertStructuredContentPath('email_mentioned', false)
            ->assertStructuredContentPath('email_mode', 'batched');
    });

    it('rejects invalid timezone or mode values', function (): void {
        $fixture = stackFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(UpdateNotificationSettings::class, [
                'digest_timezone' => 'Not/ATimezone',
            ])
            ->assertHasErrors();
    });
});
