<?php

namespace App\Mcp\Tools;

use App\Actions\AgentFollowUp\Data\ScheduleAgentFollowUpData;
use App\Actions\AgentFollowUp\ScheduleAgentFollowUp;
use App\Enums\GatewayTool;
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

#[Name(GatewayTool::ScheduleFollowUp->value)]
#[Description('Come back to something later for the person who started this run. After the due time you are started again with your note as the request, and your answer goes to their kviqi inbox, which is how you reach them. Give due_in_hours or due_at, at most '.ScheduleAgentFollowUpData::MAX_DAYS_AHEAD.' days ahead. At most '.ScheduleAgentFollowUp::MAX_OPEN.' follow-ups can wait at once.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ScheduleFollowUp extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'note' => $schema->string()->max(ScheduleAgentFollowUpData::MAX_NOTE_LENGTH)->description('What to do then, written to yourself. At most '.ScheduleAgentFollowUpData::MAX_NOTE_LENGTH.' characters.')->required(),
            'due_in_hours' => $schema->integer()->min(1)->max(ScheduleAgentFollowUpData::MAX_DUE_IN_HOURS)->description('Hours from now, from 1 to '.ScheduleAgentFollowUpData::MAX_DUE_IN_HOURS.'.'),
            'due_at' => $schema->string()->description('An ISO 8601 date and time instead of due_in_hours.'),
            'task' => $schema->string()->description('The id of a task the follow-up is about.'),
        ];
    }

    public function handle(Request $request, ScheduleAgentFollowUp $scheduleAgentFollowUp): ResponseFactory
    {
        $data = ScheduleAgentFollowUpData::validateAndCreate(array_filter([
            'note' => $request->get('note'),
            'due_in_hours' => $request->get('due_in_hours'),
            'due_at' => $request->get('due_at'),
            'task' => $request->get('task'),
        ], fn (mixed $value): bool => $value !== null));

        return Response::structured($scheduleAgentFollowUp->handle(
            $this->gateway->run(),
            $this->gateway->viewer(),
            $data,
            $this->optionalTask($data->task),
        )->toArray());
    }
}
