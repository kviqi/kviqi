<?php

use App\Actions\Conversation\AddConversationAgent;
use App\Actions\Conversation\AddConversationMembers;
use App\Actions\Conversation\Data\AddConversationAgentData;
use App\Actions\Conversation\Data\AddConversationMembersData;
use App\Actions\Conversation\Data\ConversationPersonData;
use App\Actions\Conversation\Data\DirectMessageData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\ListMessageablePeople;
use App\Actions\Conversation\RemoveConversationAgent;
use App\Actions\Conversation\RemoveConversationMember;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\StartDirectMessage;
use App\Enums\AgentRunStatus;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * A chat started by a member, with the stack's admin and a second member in it, and the second
 * member's agent Frank. The admin is the stack admin, and `outsider` is a member not in it.
 *
 * @return array<string, mixed>
 */
function groupChatFixture(): array
{
    $fixture = stackFixture();
    $fixture['creator'] = $fixture['member'];
    $fixture['colleague'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['outsider'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['colleague'])->create(['name' => 'Frank']);
    $fixture['chat'] = Conversation::factory()
        ->chat($fixture['creator'], $fixture['admin'], $fixture['colleague'], $fixture['agent']->user)
        ->create();

    return $fixture;
}

/**
 * @return list<int>
 */
function memberIds(Conversation $conversation): array
{
    return $conversation->participants()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all();
}

function removeAgentAs(User $person, Conversation $conversation, string $agentPublicId): void
{
    $remove = app(RemoveConversationAgent::class);

    $remove->handle($person, $conversation, $remove->findAgent($conversation, $agentPublicId));
}

function startDirectMessageWith(User $person, string $email): Conversation
{
    return app(StartDirectMessage::class)->handle($person, ConversationPersonData::from(['email' => $email]));
}

describe('StartDirectMessage action', function (): void {
    it('opens the one direct conversation with another person, whatever the email\'s case', function (): void {
        ['member' => $person, 'admin' => $other] = stackFixture();

        $first = startDirectMessageWith($person, strtoupper($other->email));
        $second = startDirectMessageWith($other, $person->email);

        expect($second->id)->toBe($first->id);
        expect($first->fresh()->kind)->toBe(ConversationKind::Direct);
        expect(memberIds($first))->toEqualCanonicalizing([$person->id, $other->id]);
        expect($first->messages()->exists())->toBeFalse();
    });

    it('refuses anyone who is not another person in the stack', function (Closure $makeOther): void {
        $fixture = stackFixture();
        $other = $makeOther($fixture);

        expectValidationError(fn () => startDirectMessageWith($fixture['member'], $other->email), 'email');

        expect(Conversation::query()->where('pair_key', Conversation::pairKey($fixture['member'], $other))->exists())->toBeFalse();
    })->with([
        'themselves' => [fn (array $fixture): User => $fixture['member']],
        'an agent' => [fn (array $fixture): User => AiAgent::factory()->ownedBy($fixture['member'])->create()->user],
        'a connected tool' => [fn (array $fixture): User => User::factory()->integration()->create(['stack_id' => $fixture['stack']->id])],
        'a person in another stack' => [fn (array $fixture): User => User::factory()->create()],
    ]);

    it('opens the one direct conversation with your own agent, the one it reaches you in', function (): void {
        ['member' => $person] = stackFixture();
        $agent = AiAgent::factory()->ownedBy($person)->create();

        $first = app(StartDirectMessage::class)->handleData($person, DirectMessageData::from(['agent_public_id' => $agent->public_id]));
        $second = app(StartDirectMessage::class)->withAgent($person, $agent->public_id);

        expect($second->id)->toBe($first->id);
        expect($first->fresh()->kind)->toBe(ConversationKind::Direct);
        expect($first->pair_key)->toBe(Conversation::pairKey($person, $agent->user));
        expect(memberIds($first))->toEqualCanonicalizing([$person->id, $agent->user_id]);
    });

    it('starts the agent when you reply to it in the direct conversation', function (): void {
        ['member' => $person] = stackFixture();
        $agent = AiAgent::factory()->ownedBy($person)->create();
        $conversation = app(StartDirectMessage::class)->withAgent($person, $agent->public_id);

        app(ReplyToConversation::class)->handle($person, $conversation, new ReplyToConversationData('Hello there'));

        expect(AiRun::query()->where('agent_id', $agent->id)->where('conversation_id', $conversation->id)->exists())->toBeTrue();
    });

    it('refuses an agent that is not one of yours', function (): void {
        ['member' => $person, 'admin' => $other] = stackFixture();
        $agent = AiAgent::factory()->ownedBy($other)->create();

        expectValidationError(fn () => app(StartDirectMessage::class)->withAgent($person, $agent->public_id), 'agent_public_id');

        expect(Conversation::query()->where('pair_key', Conversation::pairKey($person, $agent->user))->exists())->toBeFalse();
    });
});

describe('ListMessageablePeople action', function (): void {
    it('lists the other people in the stack by name, without agents, tools or other stacks', function (): void {
        ['stack' => $stack, 'member' => $person, 'admin' => $admin] = stackFixture();
        $admin->update(['name' => 'Cid']);
        User::factory()->create(['stack_id' => $stack->id, 'name' => 'Ada']);
        AiAgent::factory()->ownedBy($person)->create(['name' => 'Aardvark']);
        User::factory()->integration()->create(['stack_id' => $stack->id, 'name' => 'Abe the tool']);
        User::factory()->create(['name' => 'Abby elsewhere']);

        $people = app(ListMessageablePeople::class)->handle($person);

        expect($people->pluck('name')->all())->toBe(['Ada', 'Cid']);
    });
});

describe('AddConversationMembers action', function (): void {
    it('adds people from the stack with what was posted before counted as read, once each', function (): void {
        $fixture = groupChatFixture();
        $latest = ConversationMessage::factory()->from($fixture['creator'], $fixture['chat'])->create();
        $newcomer = $fixture['outsider'];

        app(AddConversationMembers::class)->handle($fixture['colleague'], $fixture['chat'], AddConversationMembersData::from([
            'emails' => [strtoupper($newcomer->email), $newcomer->email, $fixture['admin']->email],
        ]));

        expect(memberIds($fixture['chat']))->toEqualCanonicalizing([
            $fixture['creator']->id, $fixture['admin']->id, $fixture['colleague']->id, $fixture['agent']->user_id, $newcomer->id,
        ]);
        expect(ConversationParticipant::query()->where('conversation_id', $fixture['chat']->id)->where('user_id', $newcomer->id)->value('last_read_message_id'))
            ->toBe($latest->id);
    });

    it('adds nobody when one of the emails is not a person in the stack', function (Closure $makeUser): void {
        $fixture = groupChatFixture();
        $before = memberIds($fixture['chat']);

        expectValidationError(fn () => app(AddConversationMembers::class)->handle($fixture['creator'], $fixture['chat'], AddConversationMembersData::from([
            'emails' => [$fixture['outsider']->email, $makeUser($fixture)->email],
        ])), 'emails');

        expect(memberIds($fixture['chat']))->toEqualCanonicalizing($before);
    })->with([
        'an agent' => [fn (array $fixture): User => AiAgent::factory()->ownedBy($fixture['creator'])->create()->user],
        'a connected tool' => [fn (array $fixture): User => User::factory()->integration()->create(['stack_id' => $fixture['stack']->id])],
        'a person in another stack' => [fn (array $fixture): User => User::factory()->create()],
    ]);

    it('refuses to add people to a direct conversation', function (): void {
        $fixture = agentConversationFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expectValidationError(fn () => app(AddConversationMembers::class)->handle($fixture['user'], $fixture['conversation'], AddConversationMembersData::from([
            'emails' => [$colleague->email],
        ])), 'emails');

        expect($fixture['conversation']->hasParticipant($colleague))->toBeFalse();
    });
});

describe('RemoveConversationMember action', function (): void {
    it('takes the person and their agents out, and stops their runs in it', function (Closure $actor): void {
        $fixture = groupChatFixture();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['colleague']->id,
            'conversation_id' => $fixture['chat']->id,
            'status' => AgentRunStatus::Running,
        ]);

        app(RemoveConversationMember::class)->handle($actor($fixture), $fixture['chat'], ConversationPersonData::from([
            'email' => $fixture['colleague']->email,
        ]));

        expect(memberIds($fixture['chat']))->toEqualCanonicalizing([$fixture['creator']->id, $fixture['admin']->id]);
        expect($run->fresh()->status)->toBe(AgentRunStatus::Cancelled);
    })->with([
        'its creator' => [fn (array $fixture): User => $fixture['creator']],
        'a stack admin' => [fn (array $fixture): User => $fixture['admin']],
    ]);

    it('refuses a person who is neither the creator nor a stack admin', function (): void {
        $fixture = groupChatFixture();
        $before = memberIds($fixture['chat']);

        expect(fn () => app(RemoveConversationMember::class)->handle($fixture['colleague'], $fixture['chat'], ConversationPersonData::from([
            'email' => $fixture['admin']->email,
        ])))->toThrow(AuthorizationException::class);

        expect(memberIds($fixture['chat']))->toEqualCanonicalizing($before);
    });

    it('refuses to remove the remover, or someone not in it', function (Closure $target): void {
        $fixture = groupChatFixture();
        $before = memberIds($fixture['chat']);

        expectValidationError(fn () => app(RemoveConversationMember::class)->handle($fixture['creator'], $fixture['chat'], ConversationPersonData::from([
            'email' => $target($fixture)->email,
        ])), 'email');

        expect(memberIds($fixture['chat']))->toEqualCanonicalizing($before);
    })->with([
        'themselves' => [fn (array $fixture): User => $fixture['creator']],
        'someone not in it' => [fn (array $fixture): User => $fixture['outsider']],
        'an agent' => [fn (array $fixture): User => $fixture['agent']->user],
    ]);
});

describe('AddConversationAgent action', function (): void {
    it('adds the person\'s own usable agent, once', function (): void {
        $fixture = groupChatFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['creator'])->create();
        $add = fn () => app(AddConversationAgent::class)->handle($fixture['creator'], $fixture['chat'], AddConversationAgentData::from(['agent_public_id' => $agent->public_id]));

        $add();
        $add();

        expect(ConversationParticipant::query()->where('conversation_id', $fixture['chat']->id)->where('user_id', $agent->user_id)->count())->toBe(1);
    });

    it('refuses an agent the person cannot use', function (Closure $makeAgent): void {
        $fixture = groupChatFixture();
        $agent = $makeAgent($fixture);

        expectValidationError(fn () => app(AddConversationAgent::class)->handle($fixture['creator'], $fixture['chat'], AddConversationAgentData::from([
            'agent_public_id' => $agent->public_id,
        ])), 'agent_public_id');

        expect($fixture['chat']->hasParticipant($agent->user))->toBeFalse();
    })->with([
        'a colleague\'s agent' => [fn (array $fixture): AiAgent => AiAgent::factory()->ownedBy($fixture['outsider'])->create()],
        'an inactive agent' => [fn (array $fixture): AiAgent => AiAgent::factory()->ownedBy($fixture['creator'])->create(['active' => false])],
    ]);

    it('refuses to add an agent to a direct conversation', function (): void {
        $fixture = agentConversationFixture();
        $otherAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        expectValidationError(fn () => app(AddConversationAgent::class)->handle($fixture['user'], $fixture['conversation'], AddConversationAgentData::from([
            'agent_public_id' => $otherAgent->public_id,
        ])), 'agent_public_id');

        expect($fixture['conversation']->hasParticipant($otherAgent->user))->toBeFalse();
    });
});

describe('RemoveConversationAgent action', function (): void {
    it('takes the agent out and stops its live run in it', function (Closure $actor): void {
        $fixture = groupChatFixture();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['colleague']->id,
            'conversation_id' => $fixture['chat']->id,
            'status' => AgentRunStatus::Running,
        ]);

        removeAgentAs($actor($fixture), $fixture['chat'], $fixture['agent']->public_id);

        expect($fixture['chat']->hasParticipant($fixture['agent']->user))->toBeFalse();
        expect($fixture['chat']->hasParticipant($fixture['colleague']))->toBeTrue();
        expect($run->fresh()->status)->toBe(AgentRunStatus::Cancelled);
    })->with([
        'its owner' => [fn (array $fixture): User => $fixture['colleague']],
        'the chat\'s creator' => [fn (array $fixture): User => $fixture['creator']],
        'a stack admin' => [fn (array $fixture): User => $fixture['admin']],
    ]);

    it('refuses a person who is not its owner, the creator or a stack admin', function (): void {
        $fixture = groupChatFixture();
        ConversationParticipant::factory()->create(['conversation_id' => $fixture['chat']->id, 'user_id' => $fixture['outsider']->id]);

        expect(fn () => removeAgentAs($fixture['outsider'], $fixture['chat'], $fixture['agent']->public_id))
            ->toThrow(AuthorizationException::class);

        expect($fixture['chat']->hasParticipant($fixture['agent']->user))->toBeTrue();
    });

    it('refuses an agent that is not in it', function (): void {
        $fixture = groupChatFixture();
        $elsewhere = AiAgent::factory()->ownedBy($fixture['creator'])->create();

        expectValidationError(fn () => removeAgentAs($fixture['creator'], $fixture['chat'], $elsewhere->public_id), 'agent_public_id');
    });
});

describe('ConversationPolicy for chats and channels', function (): void {
    it('lets any person in it add people and agents, and only its creator and stack admins manage it', function (string $who, array $expected): void {
        $fixture = groupChatFixture();
        $channel = Conversation::factory()
            ->channel($fixture['creator'], $fixture['admin'], $fixture['colleague'], $fixture['agent']->user)
            ->create();
        $actor = match ($who) {
            'creator' => $fixture['creator'],
            'admin' => $fixture['admin'],
            'colleague' => $fixture['colleague'],
            'agent' => $fixture['agent']->user,
            'outsider' => $fixture['outsider'],
        };

        $allowed = collect(['addMembers', 'addAgent', 'removeMember', 'updateChannel', 'manageTools'])
            ->filter(fn (string $ability): bool => Gate::forUser($actor)->allows($ability, $channel))
            ->values()
            ->all();

        expect($allowed)->toBe($expected);
    })->with([
        'its creator' => ['creator', ['addMembers', 'addAgent', 'removeMember', 'updateChannel', 'manageTools']],
        'a stack admin in it' => ['admin', ['addMembers', 'addAgent', 'removeMember', 'updateChannel', 'manageTools']],
        'a member in it' => ['colleague', ['addMembers', 'addAgent']],
        'an agent in it' => ['agent', []],
        'a member not in it' => ['outsider', []],
    ]);

    it('keeps a channel\'s settings and tools to channels', function (): void {
        $fixture = groupChatFixture();

        expect(Gate::forUser($fixture['creator'])->allows('updateChannel', $fixture['chat']))->toBeFalse();
        expect(Gate::forUser($fixture['creator'])->allows('manageTools', $fixture['chat']))->toBeFalse();
        expect(Gate::forUser($fixture['creator'])->allows('removeMember', $fixture['chat']))->toBeTrue();
    });
});
