<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\Helpers\ResolveStatusSetByKey;
use App\Enums\StatusType;
use App\Models\Status;
use App\Models\StatusSet;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * A tool on the stack's status sets, the lanes its projects, sprints and lists use. Anyone in
 * the stack may change them, as on the status sets page.
 */
abstract class StatusSetTool extends PersonalTool
{
    /**
     * The `status_set` argument, and `status` for a tool on one status.
     *
     * @return array<string, mixed>
     */
    protected function statusSetSchema(JsonSchema $schema, bool $withStatus = false): array
    {
        return [
            'status_set' => $schema->string()->description('The status set key, from list_status_sets or get_container.')->required(),
            ...($withStatus ? ['status' => $schema->string()->description('The status key, from list_status_sets.')->required()] : []),
        ];
    }

    /**
     * The `type` and `color` arguments of a status.
     *
     * @return array<string, mixed>
     */
    protected function statusFieldsSchema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(array_column(StatusType::cases(), 'value'))->description('open: not started. active: being worked on. closed: finished but not done, such as waiting to deploy. done: finished.'),
            'color' => $schema->string()->description('A hex color such as #22c55e.'),
        ];
    }

    /**
     * The status set the `status_set` argument names by its key. It is always looked up in the
     * person's own stack, a platform admin's too, which is why this doesn't use `requested()`:
     * `StatusSet`'s route binding lets a platform admin reach every stack.
     *
     * @throws AuthorizationException|ValidationException
     */
    protected function requestedStatusSet(Request $request): StatusSet
    {
        $key = $this->idArgument($request, 'status_set');
        $this->authorize('manage-status-sets');

        return app(ResolveStatusSetByKey::class)->forStack((int) $this->person()->stack_id, $key, 'status_set');
    }

    /**
     * The status the `status` argument names by its key, in that set: a key is only unique
     * within its set.
     *
     * @throws AuthorizationException when the set has none
     */
    protected function requestedStatus(Request $request, StatusSet $statusSet): Status
    {
        $key = $this->idArgument($request, 'status');

        $status = $statusSet->statuses()->where('key', $key)->first()
            ?? throw new AuthorizationException("Status set {$statusSet->key} has no status {$key}.");

        return $status->setRelation('statusSet', $statusSet);
    }
}
