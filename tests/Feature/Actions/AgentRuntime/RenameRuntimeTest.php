<?php

use App\Actions\AgentRuntime\Data\RenameRuntimeData;
use App\Actions\AgentRuntime\RenameRuntime;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\RenameRuntime as RenameRuntimeTool;
use App\Models\AiRuntime;
use App\Models\User;

describe('renaming a runtime', function (): void {
    it('gives the runtime the new name, trimmed', function (): void {
        $owner = User::factory()->create();
        $runtime = AiRuntime::factory()->ownedBy($owner)->create(['name' => 'kofoed-laptop (desktop app)']);

        app(RenameRuntime::class)->handle($runtime, RenameRuntimeData::from(['name' => ' Work laptop ']));

        expect($runtime->fresh()->name)->toBe('Work laptop');
    });

    it('needs a name', function (string $name): void {
        expectValidationError(fn () => RenameRuntimeData::validateAndCreate(['name' => $name]), 'name');
    })->with([
        'empty' => [''],
        'only spaces' => ['   '],
        'too long' => [str_repeat('a', 256)],
    ]);

    it('may be done by whoever may revoke the runtime', function (): void {
        $owner = User::factory()->create();
        $member = User::factory()->create(['stack_id' => $owner->stack_id]);
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $owner->stack_id]);
        $personal = AiRuntime::factory()->ownedBy($owner)->create();
        $shared = AiRuntime::factory()->ownedBy($owner)->shared()->create();

        foreach ([$owner, $member, $admin] as $user) {
            foreach ([$personal, $shared] as $runtime) {
                expect($user->can('update', $runtime))->toBe($user->can('delete', $runtime));
            }
        }
    });
});

describe('rename_runtime on the personal MCP', function (): void {
    it('renames your own runtime', function (): void {
        $owner = User::factory()->create();
        $runtime = AiRuntime::factory()->ownedBy($owner)->create();

        PersonalServer::actingAs($owner)
            ->tool(RenameRuntimeTool::class, ['runtime' => $runtime->public_id, 'name' => 'Work laptop'])
            ->assertOk()
            ->assertSee('Work laptop');

        expect($runtime->fresh()->name)->toBe('Work laptop');
    });

    it('refuses someone else\'s runtime, and one in another stack', function (bool $inOtherStack): void {
        $owner = User::factory()->create();
        $member = User::factory()->create(['stack_id' => $inOtherStack ? User::factory()->create()->stack_id : $owner->stack_id]);
        $runtime = AiRuntime::factory()->ownedBy($owner)->create(['name' => 'Their laptop']);

        PersonalServer::actingAs($member)
            ->tool(RenameRuntimeTool::class, ['runtime' => $runtime->public_id, 'name' => 'Mine now'])
            ->assertHasErrors();

        expect($runtime->fresh()->name)->toBe('Their laptop');
    })->with([
        'another member\'s' => [false],
        'another stack\'s' => [true],
    ]);
});
