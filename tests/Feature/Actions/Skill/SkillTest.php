<?php

use App\Actions\Skill\CreateSkill;
use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\DeleteSkill;
use App\Actions\Skill\Helpers\ReadSkillFile;
use App\Actions\Skill\Helpers\ResolveAgentSkills;
use App\Actions\Skill\Helpers\SkillPlace;
use App\Actions\Skill\ListSkills;
use App\Actions\Skill\UpdateSkill;
use App\Enums\ContainerVisibility;
use App\Enums\SkillLevel;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A stack with its admin, a member who owns an agent and is in its project, and another member.
 *
 * @return array<string, mixed>
 */
function skillFixture(): array
{
    $fixture = taskFixture();
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['other'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->users()->attach($fixture['member']);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['name' => 'Karl']);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function skillData(string $name, array $attributes = []): SaveSkillData
{
    return SaveSkillData::validateAndCreate([
        'name' => $name,
        'description' => "Use for {$name}.",
        'instructions' => "Do {$name} well.",
        ...$attributes,
    ]);
}

describe('making skills', function (): void {
    it('makes a skill for the workspace, a project or an agent, and lets each place use the same name', function (): void {
        $fixture = skillFixture();

        $workspace = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::workspace($fixture['stack']->id), skillData('triage'));
        $project = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::project($fixture['container']), skillData('triage'));
        $agent = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::agent($fixture['agent']), skillData('triage', [
            'files' => [['path' => 'references/checklist.md', 'content' => '- [ ] steps']],
        ]));

        expect([$workspace->level(), $project->level(), $agent->level()])->toBe([SkillLevel::Workspace, SkillLevel::Project, SkillLevel::Agent])
            ->and($workspace->stack_id)->toBe($fixture['stack']->id)
            ->and($agent->files)->toBe([['path' => 'references/checklist.md', 'content' => '- [ ] steps']])
            ->and($workspace->files)->toBe([]);
    });

    it('refuses a second skill of the same name in the same place', function (): void {
        $fixture = skillFixture();
        app(CreateSkill::class)->handle($fixture['member'], SkillPlace::project($fixture['container']), skillData('triage'));
        $other = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::project($fixture['container']), skillData('release'));

        expectValidationError(fn () => app(CreateSkill::class)->handle($fixture['other'], SkillPlace::project($fixture['container']), skillData('triage')), 'name');
        expectValidationError(fn () => app(UpdateSkill::class)->handle($other, skillData('triage')), 'name');
    });

    it('checks the name and the reference files', function (array $input, string $field): void {
        expect(fn () => skillData('ok', $input))->toThrow(ValidationException::class);

        try {
            skillData('ok', $input);
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey($field);
        }
    })->with([
        'a name with capitals' => [['name' => 'Release-Notes'], 'name'],
        'a name with a double hyphen' => [['name' => 'release--notes'], 'name'],
        'a file outside the folder' => [['files' => [['path' => '../secret.md', 'content' => 'x']]], 'files.0.path'],
        'a file that hides' => [['files' => [['path' => 'references/.env', 'content' => 'x']]], 'files.0.path'],
        'a file named like the instructions' => [['files' => [['path' => 'SKILL.md', 'content' => 'x']]], 'files.0.path'],
        'the same file twice' => [['files' => [['path' => 'a.md', 'content' => 'x'], ['path' => 'a.md', 'content' => 'y']]], 'files.0.path'],
    ]);

    it('changes and deletes a skill in place', function (): void {
        $fixture = skillFixture();
        $skill = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::workspace($fixture['stack']->id), skillData('triage'));

        app(UpdateSkill::class)->handle($skill, skillData('bug-triage', ['description' => '  Use for bugs.  ']));

        expect($skill->fresh()->only(['name', 'description']))->toBe(['name' => 'bug-triage', 'description' => 'Use for bugs.']);

        app(DeleteSkill::class)->handle($skill);

        expect(Skill::query()->whereKey($skill->id)->exists())->toBeFalse();
    });
});

describe('who may change a skill', function (): void {
    it('lets anyone make one, and only its maker or an admin change a workspace or project skill', function (): void {
        $fixture = skillFixture();
        $skill = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::workspace($fixture['stack']->id), skillData('triage'));

        expect(Gate::forUser($fixture['other'])->allows('create', [Skill::class, SkillPlace::workspace($fixture['stack']->id)]))->toBeTrue()
            ->and(Gate::forUser($fixture['member'])->allows('update', $skill))->toBeTrue()
            ->and(Gate::forUser($fixture['other'])->allows('update', $skill))->toBeFalse()
            ->and(Gate::forUser($fixture['user'])->allows('delete', $skill))->toBeTrue();
    });

    it('lets whoever may change an agent change its own skills', function (): void {
        $fixture = skillFixture();
        $skill = app(CreateSkill::class)->handle($fixture['member'], SkillPlace::agent($fixture['agent']), skillData('triage'));

        expect(Gate::forUser($fixture['member'])->allows('update', $skill))->toBeTrue()
            ->and(Gate::forUser($fixture['other'])->allows('update', $skill))->toBeFalse()
            ->and(Gate::forUser($fixture['other'])->allows('create', [Skill::class, SkillPlace::agent($fixture['agent'])]))->toBeFalse();
    });

    it('keeps a hidden project\'s skills from people who can\'t see the project', function (): void {
        $fixture = skillFixture();
        $hidden = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'visibility' => ContainerVisibility::Invited,
        ]);
        $skill = app(CreateSkill::class)->handle($fixture['user'], SkillPlace::project($hidden), skillData('secret-process'));

        $seen = app(ListSkills::class)->forAgent($fixture['agent'], $fixture['other']);

        expect(Gate::forUser($fixture['other'])->allows('view', $skill))->toBeFalse()
            ->and(Gate::forUser($fixture['other'])->allows('create', [Skill::class, SkillPlace::project($hidden)]))->toBeFalse()
            ->and(collect($seen->projects)->pluck('public_id'))->not->toContain($hidden->public_id);
    });
});

describe('the skills an agent gets', function (): void {
    it('takes the most specific skill of each name: its own, then the project\'s, then the workspace\'s', function (): void {
        $fixture = skillFixture();
        $create = app(CreateSkill::class);
        $create->handle($fixture['member'], SkillPlace::workspace($fixture['stack']->id), skillData('alpha'));
        $create->handle($fixture['member'], SkillPlace::workspace($fixture['stack']->id), skillData('beta'));
        $create->handle($fixture['member'], SkillPlace::project($fixture['container']), skillData('beta', ['instructions' => 'Project beta.']));
        $create->handle($fixture['member'], SkillPlace::project($fixture['container']), skillData('gamma', ['instructions' => 'Project gamma.']));
        $create->handle($fixture['member'], SkillPlace::agent($fixture['agent']), skillData('gamma', ['instructions' => 'Own gamma.']));
        $otherProject = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $create->handle($fixture['member'], SkillPlace::project($otherProject), skillData('delta'));

        $inProject = app(ResolveAgentSkills::class)->handle($fixture['agent'], $fixture['container']);
        $outside = app(ResolveAgentSkills::class)->handle($fixture['agent']);

        expect($inProject->keys()->all())->toBe(['alpha', 'beta', 'gamma'])
            ->and($inProject['beta']->instructions)->toBe('Project beta.')
            ->and($inProject['gamma']->instructions)->toBe('Own gamma.')
            ->and($outside->keys()->all())->toBe(['alpha', 'beta', 'gamma'])
            ->and($outside['beta']->instructions)->toBe('Do beta well.');
    });

    it('lists an agent\'s own skills, the workspace\'s and each project\'s for its page', function (): void {
        $fixture = skillFixture();
        $create = app(CreateSkill::class);
        $create->handle($fixture['member'], SkillPlace::workspace($fixture['stack']->id), skillData('alpha'));
        $create->handle($fixture['member'], SkillPlace::project($fixture['container']), skillData('beta'));
        $create->handle($fixture['member'], SkillPlace::agent($fixture['agent']), skillData('gamma'));

        $skills = app(ListSkills::class)->forAgent($fixture['agent'], $fixture['member']);

        expect(collect($skills->own)->pluck('name')->all())->toBe(['gamma'])
            ->and($skills->workspace)->toBe(['alpha'])
            ->and($skills->projects)->toHaveCount(1)
            ->and($skills->projects[0]->public_id)->toBe($fixture['container']->public_id)
            ->and($skills->projects[0]->names)->toBe(['beta'])
            ->and($skills->own[0]->can_edit)->toBeTrue();
    });
});

describe('the skill pages and routes', function (): void {
    it('adds, changes and deletes skills over http, and refuses someone else\'s', function (): void {
        $fixture = skillFixture();
        $this->actingAs($fixture['member']);

        $this->post(route('skills.store'), ['name' => 'triage', 'description' => 'Use for bugs.', 'instructions' => 'Sort them.'])->assertRedirect();
        $this->post(route('containers.skills.store', $fixture['container']), ['name' => 'release', 'description' => 'Use for releases.', 'instructions' => 'Ship it.'])->assertRedirect();
        $this->post(route('agents.skills.store', $fixture['agent']), ['name' => 'review', 'description' => 'Use for reviews.', 'instructions' => 'Look closely.'])->assertRedirect();
        $skill = Skill::query()->where('stack_id', $fixture['stack']->id)->where('name', 'triage')->sole();

        $this->get(route('skills.index'))->assertOk();
        $this->get(route('containers.settings.skills', $fixture['container']))->assertOk();
        $this->put(route('skills.update', $skill), ['name' => 'bug-triage', 'description' => 'Use for bugs.', 'instructions' => 'Sort them.'])->assertRedirect();

        $this->actingAs($fixture['other']);
        $this->delete(route('skills.destroy', $skill))->assertForbidden();
        $this->post(route('agents.skills.store', $fixture['agent']), ['name' => 'x', 'description' => 'x', 'instructions' => 'x'])->assertForbidden();

        expect(Skill::query()->where('stack_id', $fixture['stack']->id)->pluck('name')->sort()->values()->all())->toBe(['bug-triage', 'release', 'review']);
    });
});

describe('reading a SKILL.md', function (): void {
    it('reads the name and description from the front matter and the instructions below it', function (string $frontMatter, string $description): void {
        $read = app(ReadSkillFile::class)->handle("---\n{$frontMatter}\nlicense: MIT\n---\n\n# Steps\n\nDo it.\n");

        expect($read)->toBe(['name' => 'release-notes', 'description' => $description, 'instructions' => "# Steps\n\nDo it."]);
    })->with([
        'plain' => ["name: release-notes\ndescription: Use for release notes.", 'Use for release notes.'],
        'quoted' => ["name: \"release-notes\"\ndescription: 'Use when it''s release day.'", "Use when it's release day."],
        'folded' => ["name: release-notes\ndescription: >\n  Use for release\n  notes.", 'Use for release notes.'],
        'literal' => ["name: release-notes\ndescription: |\n  Use for release\n  notes.", "Use for release\nnotes."],
    ]);

    it('refuses a file without front matter, or without a name or description', function (string $markdown): void {
        expectValidationError(fn () => app(ReadSkillFile::class)->handle($markdown), 'skill_md');
    })->with([
        'no front matter' => ["# Just text\n"],
        'unclosed' => ["---\nname: x\ndescription: y\n"],
        'no name' => ["---\ndescription: y\n---\nBody\n"],
        'no description' => ["---\nname: x\n---\nBody\n"],
    ]);
});

describe('the skills a run gets', function (): void {
    it('sends the agent\'s skills for the task\'s project with the run, the most specific of each name', function (): void {
        $fixture = agentTaskFixture();
        $create = app(CreateSkill::class);
        $create->handle($fixture['user'], SkillPlace::workspace($fixture['stack']->id), skillData('alpha'));
        $create->handle($fixture['user'], SkillPlace::workspace($fixture['stack']->id), skillData('beta'));
        $create->handle($fixture['user'], SkillPlace::project($fixture['container']), skillData('beta', [
            'instructions' => 'Project beta.',
            'files' => [['path' => 'notes.md', 'content' => 'Notes']],
        ]));
        $create->handle($fixture['user'], SkillPlace::agent($fixture['agent']), skillData('gamma'));
        startCodingRun($fixture);

        $skills = syncAgentRuntime($fixture)->claims[0]->skills;

        expect(collect($skills)->pluck('name')->all())->toBe(['alpha', 'beta', 'gamma'])
            ->and($skills[1]->instructions)->toBe('Project beta.')
            ->and($skills[1]->files[0]->path)->toBe('notes.md');
    });
});
