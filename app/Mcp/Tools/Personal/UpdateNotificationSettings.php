<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\NotificationSettings\Data\UpdateNotificationSettingsData;
use App\Actions\NotificationSettings\UpdateNotificationSettings as UpdateNotificationSettingsAction;
use App\Enums\EmailNotificationMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('update_notification_settings')]
#[Description('Change your email notification settings. Pass only the fields you want to change; everything defaults to off. email_mode is "batched" (wait a few minutes and group unseen items) or "daily_digest".')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateNotificationSettings extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'email_assigned' => $schema->boolean()->description('Email when assigned to a task.'),
            'email_mentioned' => $schema->boolean()->description('Email when mentioned in a comment or chat.'),
            'email_replied' => $schema->boolean()->description('Email when someone replies to your comment thread.'),
            'email_agent_waiting' => $schema->boolean()->description('Email when an agent asks a question, shares a plan, or waits for your approval.'),
            'email_mode' => $schema->string()->enum([EmailNotificationMode::Batched->value, EmailNotificationMode::DailyDigest->value])->description('Delivery mode: "batched" or "daily_digest".'),
            'digest_hour' => $schema->integer()->description('Hour of day (0-23) to send the daily digest.'),
            'digest_timezone' => $schema->string()->description('IANA timezone for the daily digest, such as "UTC" or "Europe/Copenhagen".'),
        ];
    }

    public function handle(Request $request, UpdateNotificationSettingsAction $updateNotificationSettings): ResponseFactory
    {
        $payload = [];

        foreach (['email_assigned', 'email_mentioned', 'email_replied', 'email_agent_waiting', 'email_mode', 'digest_hour', 'digest_timezone'] as $field) {
            if ($request->has($field)) {
                $payload[$field] = $request->get($field);
            }
        }

        $data = UpdateNotificationSettingsData::validateAndCreate($payload);

        return Response::structured($updateNotificationSettings->handle($this->person(), $data)->toArray());
    }
}
