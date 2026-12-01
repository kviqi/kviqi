<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Skill\CreateSkill as CreateSkillAction;
use App\Models\Skill;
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

#[Name('create_skill')]
#[Description('Add a skill: know-how an agent reads when a task needs it. Leave out project and agent for a workspace skill, which every agent gets; give a project for the agents working in it, or an agent for that agent alone. Give a whole SKILL.md as skill_md, or name, description and instructions.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateSkill extends SkillTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [...$this->placeSchema($schema), ...$this->contentSchema($schema)];
    }

    public function handle(Request $request, CreateSkillAction $createSkill): ResponseFactory
    {
        $place = $this->place($request);
        $this->authorize('create', [Skill::class, $place]);

        $skill = $createSkill->handle($this->person(), $place, $this->skillData($request));

        $skill->setRelation('container', $place->project)->setRelation('agent', $place->agent)->setRelation('creator', $this->person());

        return Response::structured($this->skillResponse($skill, canEdit: true));
    }
}
