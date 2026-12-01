<?php

use App\Actions\Skill\Data\ImportedSkillData;
use App\Actions\Skill\Data\ImportSkillData;
use App\Actions\Skill\Data\SaveSkillData;
use App\Actions\Skill\Helpers\SkillLink;
use App\Actions\Skill\ReadSkillImport;
use App\Models\StackGitHubSetting;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const IMPORTED_SKILL_MD = "---\nname: release-notes\ndescription: Use for release notes.\n---\nList what changed.\n";

/**
 * A blob as GitHub's API returns it.
 *
 * @return array{content: string, encoding: string}
 */
function gitHubBlob(string $content): array
{
    return ['content' => base64_encode($content), 'encoding' => 'base64'];
}

/**
 * A file in a tree as GitHub's API lists it.
 *
 * @return array{path: string, type: string, mode: string, sha: string, size: int}
 */
function treeBlob(string $path, string $sha, int $size = 20, string $mode = '100644'): array
{
    return ['path' => $path, 'type' => 'blob', 'mode' => $mode, 'sha' => $sha, 'size' => $size];
}

/**
 * GitHub answering for acme/skills: the skills/release-notes folder at any ref, with a text file,
 * an image, a link and a file over the limit beside its SKILL.md; the whole tree at the default
 * branch, which also has a decoy deeper down; and the files' blobs.
 */
function fakeSkillRepository(): void
{
    Http::fake([
        'api.github.com/repos/acme/skills/git/trees/*:skills/release-notes*' => Http::response(['tree' => [
            treeBlob('SKILL.md', 'skill', 80),
            treeBlob('references/template.md', 'template'),
            treeBlob('logo.png', 'logo'),
            treeBlob('secret', 'link', mode: '120000'),
            treeBlob('huge.md', 'huge', SaveSkillData::MAX_FILE_LENGTH + 1),
        ]]),
        'api.github.com/repos/acme/skills/git/trees/HEAD*' => Http::response(['tree' => [
            treeBlob('README.md', 'readme'),
            treeBlob('skills/release-notes/SKILL.md', 'skill', 80),
            treeBlob('archive/old/release-notes/SKILL.md', 'old', 80),
        ]]),
        'api.github.com/repos/acme/skills/git/blobs/skill' => Http::response(gitHubBlob(IMPORTED_SKILL_MD)),
        'api.github.com/repos/acme/skills/git/blobs/template' => Http::response(gitHubBlob("# Template\n")),
        'api.github.com/repos/acme/skills/git/blobs/logo' => Http::response(gitHubBlob("\x89PNG\0\0")),
        '*' => Http::response(['message' => 'Not Found'], 404),
    ]);
}

/**
 * @param  array<string, string>  $input
 */
function importSkill(User $user, array $input): ImportedSkillData
{
    return app(ReadSkillImport::class)->handle($user, ImportSkillData::from($input));
}

describe('reading a skill link', function (): void {
    it('reads where a GitHub or skills.sh link points', function (string $url, ?string $ref, ?string $folder, ?string $skill): void {
        $link = SkillLink::parse($url);

        expect([$link->owner, $link->repository, $link->ref, $link->folder, $link->skill])->toBe(['acme', 'skills', $ref, $folder, $skill]);
    })->with([
        'a skills.sh page' => ['https://skills.sh/acme/skills/release-notes', null, null, 'release-notes'],
        'a GitHub folder' => ['https://github.com/acme/skills/tree/main/skills/release-notes', 'main', 'skills/release-notes', null],
        'a GitHub SKILL.md' => ['https://github.com/acme/skills/blob/v2/skills/release-notes/SKILL.md', 'v2', 'skills/release-notes', null],
        'a raw SKILL.md' => ['https://raw.githubusercontent.com/acme/skills/main/release-notes/SKILL.md', 'main', 'release-notes', null],
        'a repository with the skill at its root' => ['https://github.com/acme/skills', null, '', null],
    ]);

    it('refuses anything else', function (string $url): void {
        expectValidationError(fn () => SkillLink::parse($url), 'url');
    })->with([
        'another site' => ['https://example.com/acme/skills/release-notes'],
        'not a web link' => ['file:///etc/passwd'],
        'a folder climbing out' => ['https://github.com/acme/skills/tree/main/../../secrets'],
        'a GitHub page that is no skill' => ['https://github.com/acme/skills/issues/4'],
    ]);
});

describe('importing a skill', function (): void {
    beforeEach(function (): void {
        $this->user = User::factory()->create();
    });

    it('reads a dropped SKILL.md without saving it', function (): void {
        $imported = importSkill($this->user, ['skill_md' => IMPORTED_SKILL_MD]);

        expect($imported->skill->name)->toBe('release-notes')
            ->and($imported->skill->instructions)->toBe('List what changed.')
            ->and($imported->skipped_files)->toBe([]);
    });

    it('reads a skills.sh skill from its GitHub folder, keeping text files and naming those left out', function (): void {
        fakeSkillRepository();

        $imported = importSkill($this->user, ['url' => 'https://skills.sh/acme/skills/release-notes']);

        expect($imported->skill->name)->toBe('release-notes')
            ->and($imported->skill->files)->toBe([['path' => 'references/template.md', 'content' => "# Template\n"]])
            ->and($imported->skipped_files)->toEqualCanonicalizing(['logo.png', 'secret', 'huge.md']);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'blobs/old') || $request->hasHeader('Authorization'));
    });

    it('signs in with the workspace\'s GitHub token, for private repositories', function (): void {
        fakeSkillRepository();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $this->user->stack_id]);

        importSkill($this->user, ['url' => 'https://github.com/acme/skills/tree/main/skills/release-notes']);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization'));
    });

    it('says so when the repository or the skill can\'t be found', function (string $url): void {
        fakeSkillRepository();

        expectValidationError(fn () => importSkill($this->user, ['url' => $url]), 'url');
    })->with([
        'a private or missing repository' => ['https://github.com/acme/private/tree/main/x'],
        'no such skill' => ['https://skills.sh/acme/skills/nothing-here'],
    ]);

    it('reads a skill over http for someone in a workspace', function (): void {
        $fixture = taskFixture();

        $this->actingAs($fixture['user'])
            ->postJson(route('skills.import'), ['skill_md' => IMPORTED_SKILL_MD])
            ->assertSuccessful()
            ->assertJsonPath('skill.name', 'release-notes');
        $this->postJson(route('skills.import'), ['skill_md' => "no front matter\n"])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('skill_md');
    });
});
