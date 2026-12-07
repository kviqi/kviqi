<?php

use App\Actions\Container\DeleteContainer;
use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\GetConversation;
use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Actions\Conversation\ListConversations;
use App\Actions\Conversation\MarkConversationRead;
use App\Actions\Conversation\ReplyToConversation;
use App\Enums\AgentRunStatus;
use App\Enums\ConversationKind;
use App\Events\UserWorkspaceChanged;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Event;

describe('ListConversations action', function (): void {
    it('lists only the person\'s conversations that have messages, with their unread count', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $conversation)->count(2)->create();
        Conversation::factory()->between($person, AiAgent::factory()->ownedBy($person)->create()->user)->create();
        $colleague = User::factory()->create(['stack_id' => $person->stack_id]);
        $colleagues = Conversation::factory()->between($colleague, AiAgent::factory()->ownedBy($colleague)->create()->user)->create();
        ConversationMessage::factory()->from($colleague, $colleagues)->create();

        $conversations = app(ListConversations::class)->handle($person);

        expect($conversations->pluck('public_id')->all())->toBe([$conversation->public_id]);
        expect($conversations->sole()->unread_count)->toBe(2);
        expect($conversations->sole()->replies_start_agent)->toBeTrue();
        expect($conversations->sole()->participants[0]->email)->toBe($agentUser->email);
    });

    it('lists a chat before its first message, with its kind and title', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $direct] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $direct)->create();
        $this->travel(1)->minute();
        $chat = Conversation::factory()->chat($person, $agentUser)->create(['title' => 'Database choice']);

        $conversations = app(ListConversations::class)->handle($person);

        expect($conversations->pluck('public_id')->all())->toBe([$chat->public_id, $direct->public_id]);
        expect($conversations[0]->kind)->toBe(ConversationKind::Chat);
        expect($conversations[0]->title)->toBe('Database choice');
        expect($conversations[0]->last_message)->toBeNull();
        expect($conversations[1]->kind)->toBe(ConversationKind::Direct);
        expect($conversations[1]->title)->toBeNull();
    });

    it('names the agent behind an agent participant, and none behind a person', function (): void {
        ['user' => $person, 'agent' => $agent] = agentConversationFixture();
        $colleague = User::factory()->create(['stack_id' => $person->stack_id]);
        Conversation::factory()->chat($person, $agent->user, $colleague)->create();

        $participants = collect(app(ListConversations::class)->handle($person)->sole()->participants)->keyBy('email');

        expect($participants[$agent->user->email]->agent_public_id)->toBe($agent->public_id);
        expect($participants[$colleague->email]->agent_public_id)->toBeNull();
    });

    it('leaves out chats that belong to a container, and keeps other chats and the project\'s channel', function (): void {
        $fixture = containerChatFixture();
        $plain = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create();
        Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        $channel = Conversation::factory()->channel($fixture['member'])->create(['container_id' => $fixture['container']->id]);

        $listed = app(ListConversations::class)->handle($fixture['member'])->pluck('public_id')->all();

        expect($listed)->toEqualCanonicalizing([$plain->public_id, $channel->public_id]);
    });

    it('lists a container\'s chat again once its container is deleted', function (): void {
        $fixture = containerChatFixture();
        $chat = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        $fixture['task']->delete();

        app(DeleteContainer::class)->handle($fixture['container']->fresh());

        expect($chat->fresh()->container_id)->toBeNull();
        expect(app(ListConversations::class)->handle($fixture['member'])->pluck('public_id')->all())->toBe([$chat->public_id]);
    });

    it('lists a chat whose container was deleted before deleting made its chats plain, once migrated', function (): void {
        $fixture = containerChatFixture();
        $orphaned = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        $live = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['hiddenTask']->container_id]);
        $fixture['container']->delete();

        (require database_path('migrations/2026_12_07_085538_detach_chats_from_deleted_containers.php'))->up();

        expect($orphaned->fresh()->container_id)->toBeNull();
        expect($live->fresh()->container_id)->toBe($fixture['hiddenTask']->container_id);
        expect(app(ListConversations::class)->handle($fixture['member'])->pluck('public_id')->all())->toBe([$orphaned->public_id]);
    });

    it('lists chats that belong to a container too when asked, for picking where a routine answers', function (): void {
        $fixture = containerChatFixture();
        $plain = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create();
        $inContainer = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);

        $listed = app(ListConversations::class)->handle($fixture['member'], withContainerChats: true)->pluck('public_id')->all();

        expect($listed)->toEqualCanonicalizing([$plain->public_id, $inContainer->public_id]);
    });

    it('shows the agent\'s emoji picture and none for a person', function (): void {
        ['user' => $person, 'agent' => $agent] = agentConversationFixture();
        $agent->user->forceFill(['avatar_emoji' => '🦊'])->save();
        $colleague = User::factory()->create(['stack_id' => $person->stack_id]);
        Conversation::factory()->chat($person, $agent->user, $colleague)->create();

        $participants = collect(app(ListConversations::class)->handle($person)->sole()->participants)->keyBy('email');

        expect($participants[$agent->user->email]->avatar_emoji)->toBe('🦊');
        expect($participants[$colleague->email]->avatar_emoji)->toBeNull();
    });
});

/**
 * A run of the fixture's agent answering in its conversation.
 *
 * @param  array<string, mixed>  $fixture
 */
function runInConversation(array $fixture, User $requester, AgentRunStatus $status): AiRun
{
    return AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $requester->id,
        'conversation_id' => $fixture['conversation']->id,
        'status' => $status,
    ]);
}

describe('an agent working in a conversation', function (): void {
    it('shows the viewer\'s own live run, which they can stop, in the list and the conversation', function (): void {
        $fixture = agentConversationFixture();
        ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create();
        runInConversation($fixture, $fixture['user'], AgentRunStatus::Succeeded);
        $live = runInConversation($fixture, $fixture['user'], AgentRunStatus::Running);

        $listed = app(ListConversations::class)->handle($fixture['user'])->sole();
        $shown = app(GetConversation::class)->handle($fixture['user'], $fixture['conversation'])->conversation;

        foreach ([$listed, $shown] as $conversation) {
            expect($conversation->agent_working)->toBeTrue();
            expect($conversation->working_agents)->toHaveCount(1);
            expect($conversation->working_agents[0]->agent_public_id)->toBe($fixture['agent']->public_id);
            expect($conversation->working_agents[0]->run_public_id)->toBe($live->public_id);
            expect($conversation->working_agents[0]->is_waiting)->toBeFalse();
        }
    });

    it('shows someone else\'s live run as working, but not as one the viewer can stop', function (): void {
        $fixture = agentConversationFixture();
        ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create();
        runInConversation($fixture, User::factory()->create(['stack_id' => $fixture['stack']->id]), AgentRunStatus::Queued);

        $listed = app(ListConversations::class)->handle($fixture['user'])->sole();
        $shown = app(GetConversation::class)->handle($fixture['user'], $fixture['conversation'])->conversation;

        foreach ([$listed, $shown] as $conversation) {
            expect($conversation->agent_working)->toBeTrue();
            expect($conversation->working_agents[0]->run_public_id)->toBeNull();
            expect($conversation->working_agents[0]->is_waiting)->toBeTrue();
        }
    });

    it('names the agent that is working in a chat with several agents, not the first one', function (): void {
        $fixture = agentConversationFixture();
        $second = AiAgent::factory()->ownedBy($fixture['user'], $fixture['agent']->runtime)->create();
        ConversationParticipant::factory()->create(['conversation_id' => $fixture['conversation']->id, 'user_id' => $second->user_id]);
        $live = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $second->id,
            'requested_by' => $fixture['user']->id,
            'conversation_id' => $fixture['conversation']->id,
            'status' => AgentRunStatus::Running,
        ]);

        $shown = app(GetConversation::class)->handle($fixture['user'], $fixture['conversation'])->conversation;

        expect($shown->working_agents)->toHaveCount(1);
        expect($shown->working_agents[0]->agent_public_id)->toBe($second->public_id);
        expect($shown->working_agents[0]->run_public_id)->toBe($live->public_id);
    });

    it('shows no agent working once its runs have finished', function (): void {
        $fixture = agentConversationFixture();
        ConversationMessage::factory()->from($fixture['user'], $fixture['conversation'])->create();
        runInConversation($fixture, $fixture['user'], AgentRunStatus::Cancelled);

        $listed = app(ListConversations::class)->handle($fixture['user'])->sole();
        $shown = app(GetConversation::class)->handle($fixture['user'], $fixture['conversation'])->conversation;

        foreach ([$listed, $shown] as $conversation) {
            expect($conversation->agent_working)->toBeFalse();
            expect($conversation->working_agents)->toBe([]);
        }
    });
});

describe('GetConversation action', function (): void {
    it('returns the messages oldest first and marks the conversation as read', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        $first = ConversationMessage::factory()->from($agentUser, $conversation)->create();
        $this->travel(1)->minute();
        $second = ConversationMessage::factory()->from($person, $conversation)->create();
        $this->travel(1)->minute();
        $third = ConversationMessage::factory()->from($agentUser, $conversation)->question()->create();
        $this->travel(1)->minute();

        $thread = app(GetConversation::class)->handle($person, $conversation);

        expect(collect($thread->messages)->pluck('public_id')->all())->toBe([$first->public_id, $second->public_id, $third->public_id]);
        expect($thread->messages[1]->is_mine)->toBeTrue();
        expect($thread->messages[2]->kind->value)->toBe('question');
        expect($thread->conversation->unread_count)->toBe(0);
        expect(app(CountUnreadMessages::class)->handle($person))->toBe(0);
    });

    it('gives an agent author its emoji picture and a person none', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        $agentUser->forceFill(['avatar_emoji' => '🦊'])->save();
        ConversationMessage::factory()->from($agentUser, $conversation)->create();
        $this->travel(1)->minute();
        ConversationMessage::factory()->from($person, $conversation)->create();

        $thread = app(GetConversation::class)->handle($person, $conversation);

        expect($thread->messages[0]->author->avatar_emoji)->toBe('🦊');
        expect($thread->messages[1]->author->avatar_emoji)->toBeNull();
    });
});

describe('MarkConversationRead action', function (): void {
    it('marks what arrived so far as read, and later messages as unread again', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $conversation)->create();
        $this->travel(1)->minute();

        app(MarkConversationRead::class)->handle($person, $conversation);

        expect(app(CountUnreadMessages::class)->handle($person))->toBe(0);
        $this->travel(1)->minute();
        ConversationMessage::factory()->from($agentUser, $conversation)->create();
        expect(app(CountUnreadMessages::class)->handle($person))->toBe(1);
    });

    it('tells the person\'s other tabs only when something was unread', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $conversation)->create();
        $this->travel(1)->minute();
        Event::fake([UserWorkspaceChanged::class]);

        app(MarkConversationRead::class)->handle($person, $conversation);
        $this->travel(1)->minute();
        app(MarkConversationRead::class)->handle($person, $conversation);

        Event::assertDispatchedTimes(UserWorkspaceChanged::class, 1);
    });
});

describe('reading by message', function (): void {
    it('counts a message from the same second as the read as unread', function (): void {
        $this->freezeSecond();
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $conversation)->create();
        app(MarkConversationRead::class)->handle($person, $conversation);

        ConversationMessage::factory()->from($agentUser, $conversation)->create();

        expect(app(CountUnreadMessages::class)->handle($person))->toBe(1);
    });

    it('moves the author\'s read marker to their own message', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $conversation)->count(2)->create();

        $reply = app(ReplyToConversation::class)->handle($person, $conversation, ReplyToConversationData::from(['body' => 'Thanks.']));

        $marker = ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $person->id)->value('last_read_message_id');
        expect($marker)->toBe(ConversationMessage::query()->where('public_id', $reply->public_id)->value('id'));
        expect(app(CountUnreadMessages::class)->handle($person))->toBe(0);
    });
});

describe('FindOrCreateDirectConversation helper', function (): void {
    it('restores a missing participant of the existing conversation', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $agentUser->id)->delete();

        $found = app(FindOrCreateDirectConversation::class)->handle($person, $agentUser);

        expect($found->id)->toBe($conversation->id);
        expect($conversation->participants()->pluck('user_id')->all())->toEqualCanonicalizing([$person->id, $agentUser->id]);
    });
});

describe('CountUnreadMessages action', function (): void {
    it('counts only others\' messages after the person last read, in their own conversations', function (): void {
        ['user' => $person, 'agentUser' => $agentUser, 'conversation' => $conversation] = agentConversationFixture();
        ConversationMessage::factory()->from($agentUser, $conversation)->create();
        $this->travel(1)->minute();
        app(MarkConversationRead::class)->handle($person, $conversation);
        $this->travel(1)->minute();
        ConversationMessage::factory()->from($agentUser, $conversation)->count(2)->create();
        ConversationMessage::factory()->from($person, $conversation)->create();
        $other = Conversation::factory()->between($person, AiAgent::factory()->ownedBy($person)->create()->user)->create();
        ConversationMessage::factory()->from($other->participants()->where('user_id', '!=', $person->id)->sole()->user, $other)->create();
        $colleague = User::factory()->create(['stack_id' => $person->stack_id]);
        $colleagues = Conversation::factory()->between($colleague, AiAgent::factory()->ownedBy($colleague)->create()->user)->create();
        ConversationMessage::factory()->from($colleague, $colleagues)->create();

        expect(app(CountUnreadMessages::class)->handle($person))->toBe(3);
    });

    it('leaves out messages in chats that belong to a container, and counts those in other chats', function (): void {
        $fixture = containerChatFixture();
        $plain = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create();
        $inContainer = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        ConversationMessage::factory()->from($fixture['agent']->user, $plain)->create();
        ConversationMessage::factory()->from($fixture['agent']->user, $inContainer)->count(3)->create();

        expect(app(CountUnreadMessages::class)->handle($fixture['member']))->toBe(1);
    });

    it('leaves out approvals waiting in chats that belong to a container', function (): void {
        $fixture = containerChatFixture();
        $plain = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create();
        $inContainer = Conversation::factory()->chat($fixture['member'], $fixture['agent']->user)->create(['container_id' => $fixture['container']->id]);
        foreach ([$plain, $inContainer] as $chat) {
            $run = AiRun::factory()->create([
                'stack_id' => $fixture['stack']->id,
                'agent_id' => $fixture['agent']->id,
                'requested_by' => $fixture['member']->id,
                'conversation_id' => $chat->id,
                'status' => AgentRunStatus::Succeeded,
            ]);
            ConversationMessage::factory()->from($fixture['agent']->user, $chat)->create(['approval_id' => AiApproval::factory()->forRun($run)->create()->id]);
        }
        $this->travel(1)->minute();
        app(MarkConversationRead::class)->handle($fixture['member'], $plain);
        app(MarkConversationRead::class)->handle($fixture['member'], $inContainer);

        expect(app(CountUnreadMessages::class)->handle($fixture['member']))->toBe(1);
    });
});
