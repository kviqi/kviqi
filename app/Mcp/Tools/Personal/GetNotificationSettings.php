<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\NotificationSettings\GetNotificationSettings as GetNotificationSettingsAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_notification_settings')]
#[Description('Read your email notification settings: which kinds are on (assigned, mentioned, replied, agent_waiting), whether emails are batched or sent as a daily digest, and the digest hour and timezone.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetNotificationSettings extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, GetNotificationSettingsAction $getNotificationSettings): ResponseFactory
    {
        return Response::structured($getNotificationSettings->handle($this->person())->toArray());
    }
}
