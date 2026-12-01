<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Skill\UpdateSkill as UpdateSkillAction;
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

#[Name('update_skill')]
#[Description('Change a skill in place. Give a whole SKILL.md as skill_md, or only the fields to change: the rest stay as they are. Files, when given, replace the skill\'s files. Its maker or a stack admin changes a workspace or project skill; an agent\'s own skills follow who can edit the agent.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateSkill extends SkillTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description('The skill id, from list_skills.')->required(),
            ...$this->contentSchema($schema),
        ];
    }

    public function handle(Request $request, UpdateSkillAction $updateSkill): ResponseFactory
    {
        $skill = $this->requestedSkill($request, 'update');

        return Response::structured($this->skillResponse($updateSkill->handle($skill, $this->skillData($request, $skill)), canEdit: true));
    }
}
