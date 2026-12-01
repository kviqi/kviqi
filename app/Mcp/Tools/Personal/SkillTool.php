<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\Data\SkillData;
use App\Actions\Skill\Helpers\SkillPlace;
use App\Models\Skill;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * A tool on skills: where one belongs (the workspace, a project or an agent), and a skill as
 * the tools show it.
 */
abstract class SkillTool extends PersonalTool
{
    /**
     * The arguments that pick a place: none for the workspace, or a project or an agent.
     *
     * @return array<string, mixed>
     */
    protected function placeSchema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('A project (or sprint or list) id, for the skills every agent working in it gets. Leave out for the workspace.'),
            'agent' => $schema->string()->description('An agent id, from list_agents, for that agent\'s own skills. Leave out for the workspace.'),
        ];
    }

    /**
     * The place the arguments pick, which the person can see.
     *
     * @throws AuthorizationException|AuthenticationException|ValidationException
     */
    protected function place(Request $request): SkillPlace
    {
        if ($request->get('project') !== null && $request->get('agent') !== null) {
            throw ValidationException::withMessages(['agent' => ['Give a project or an agent, not both.']]);
        }

        return match (true) {
            $request->get('agent') !== null => SkillPlace::agent($this->requestedAgent($request, 'view')),
            $request->get('project') !== null => SkillPlace::project($this->access->container($this->idArgument($request, 'project'))),
            default => SkillPlace::workspace((int) $this->person()->stack_id),
        };
    }

    /**
     * The skill the request names, once the person may do `$ability` with it.
     *
     * @throws AuthorizationException|AuthenticationException
     */
    protected function requestedSkill(Request $request, string $ability): Skill
    {
        $skill = $this->requested($request, Skill::class, 'skill')->loadMissing(['container', 'agent']);
        $this->authorize($ability, $skill);

        return $skill;
    }

    /**
     * What a skill is saved as: a whole `SKILL.md` with its files, or the separate fields. When
     * changing `$current`, whatever isn't given stays as it is.
     *
     * @throws ValidationException
     */
    protected function skillData(Request $request, ?Skill $current = null): SaveSkillData
    {
        $files = $request->get('files', $current->files ?? []);
        $file = $request->get('skill_md');

        if (is_string($file) && trim($file) !== '') {
            return SaveSkillData::fromSkillFile($file, $files);
        }

        return SaveSkillData::validateAndCreate([
            ...collect(['name', 'description', 'instructions'])
                ->mapWithKeys(fn (string $field): array => [$field => $request->get($field, $current?->{$field})])
                ->all(),
            'files' => $files,
        ]);
    }

    /**
     * The fields of a skill, as `create_skill` and `update_skill` take them.
     *
     * @return array<string, mixed>
     */
    protected function contentSchema(JsonSchema $schema): array
    {
        return [
            'skill_md' => $schema->string()->description('A whole SKILL.md: front matter with name and description between --- lines, then the instructions. Use it instead of name, description and instructions.'),
            'name' => $schema->string()->description('Lowercase letters, digits and single hyphens, such as release-notes. At most 64 characters, and unique where the skill belongs.'),
            'description' => $schema->string()->description('When an agent should use it. At most 1024 characters.'),
            'instructions' => $schema->string()->description('Markdown: the steps, rules and examples the agent follows.'),
            'files' => $schema->array()->items($schema->object([
                'path' => $schema->string()->description('A relative path such as references/checklist.md.')->required(),
                'content' => $schema->string()->required(),
            ]))->description('Optional reference files beside the instructions. Replaces the skill\'s files.'),
        ];
    }

    /**
     * A skill as the tools return it, with where it belongs.
     *
     * @return array<string, mixed>
     */
    protected function skillResponse(Skill $skill, bool $canEdit): array
    {
        return SkillData::fromModel($skill->loadMissing('creator'), $canEdit)->toArray();
    }
}
