<?php

namespace App\Actions\Routine\Helpers;

use App\Models\AiAgent;
use App\Models\Container;

/**
 * A routine's settings, checked as its owner (`PrepareRoutineAttributes`): the attributes to
 * store, with the agent and scope they resolved to.
 */
final readonly class PreparedRoutine
{
    /**
     * @param  array{agent_id: int, container_id: int|null, name: string, instructions: string, skill_names: list<string>, schedule: array<string, mixed>, permissions: array<string, string>, delivery: array<string, mixed>, allowed_recipients: list<string>|null}  $attributes
     */
    public function __construct(
        public array $attributes,
        public AiAgent $agent,
        public ?Container $scope,
    ) {}
}
