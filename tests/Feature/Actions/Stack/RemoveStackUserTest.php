<?php

use App\Actions\Stack\Data\RemoveStackUserData;
use App\Actions\Stack\RemoveStackUser;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function removeStackUser(User $admin, User $member): void
{
    app(RemoveStackUser::class)->handle($admin, RemoveStackUserData::from(['email' => $member->email]));
}

describe('RemoveStackUser', function (): void {
    it('takes the person out of the stack and signs them out everywhere', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()->create(['container_id' => $fixture['container']->id, 'status_id' => $fixture['open']->id]);
        $task->assignees()->attach($member);
        $fixture['container']->users()->attach($member);
        $comment = TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $member->id]);

        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $member->id, 'payload' => '', 'last_activity' => time()]);
        $member->createToken('cli');
        $oauthTokenId = Str::random(80);
        DB::table('oauth_access_tokens')->insert(['id' => $oauthTokenId, 'user_id' => $member->id, 'client_id' => Str::uuid(), 'revoked' => false, 'expires_at' => now()->addDay()]);
        DB::table('oauth_refresh_tokens')->insert(['id' => Str::random(80), 'access_token_id' => $oauthTokenId, 'revoked' => false, 'expires_at' => now()->addMonth()]);
        $ownMachine = AiRuntime::factory()->ownedBy($member)->create();
        $sharedMachine = AiRuntime::factory()->ownedBy($member)->shared()->create();
        $personalAgent = AiAgent::factory()->ownedBy($member, $ownMachine)->create();

        removeStackUser($fixture['user'], $member);

        expect($member->fresh()->stack_id)->toBeNull()
            ->and($member->containers()->exists())->toBeFalse()
            ->and($member->assignedTasks()->exists())->toBeFalse()
            ->and(DB::table('sessions')->where('user_id', $member->id)->exists())->toBeFalse()
            ->and($member->tokens()->exists())->toBeFalse()
            ->and(DB::table('oauth_access_tokens')->where('id', $oauthTokenId)->value('revoked'))->toBeTruthy()
            ->and(DB::table('oauth_refresh_tokens')->where('access_token_id', $oauthTokenId)->value('revoked'))->toBeTruthy()
            ->and($ownMachine->fresh()->revoked_at)->not->toBeNull()
            ->and($sharedMachine->fresh()->revoked_at)->toBeNull()
            ->and($personalAgent->fresh()->trashed())->toBeTrue()
            ->and($task->fresh())->not->toBeNull()
            ->and($comment->fresh())->not->toBeNull();
    });

    it('does not let an admin remove themselves', function (): void {
        $fixture = stackFixture();

        expect(fn () => removeStackUser($fixture['admin'], $fixture['admin']))
            ->toThrow(ValidationException::class, "You can't remove yourself.");

        expect($fixture['admin']->fresh()->stack_id)->toBe($fixture['stack']->id);
    });

    it('does not let a member remove anyone', function (): void {
        $fixture = stackFixture();

        expect(fn () => removeStackUser($fixture['member'], $fixture['admin']))
            ->toThrow(ValidationException::class, 'Only stack administrators can manage members.');
    });

    it('does not find people in another stack', function (): void {
        $fixture = stackFixture();
        $outsider = stackFixture()['member'];

        expect(fn () => removeStackUser($fixture['admin'], $outsider))
            ->toThrow(ValidationException::class, 'This person is not a member of your workspace.');

        expect($outsider->fresh()->stack_id)->not->toBeNull();
    });
});
