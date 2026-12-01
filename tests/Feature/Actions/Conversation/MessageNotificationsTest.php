<?php

use App\Actions\Conversation\CreateChannel;
use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\SetConversationNotificationsData;
use App\Actions\Conversation\JoinChannel;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\SetConversationNotifications;
use App\Enums\ConversationKind;
use App\Enums\ConversationNotifications;
use App\Events\UserNotified;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/**
 * A public channel the admin made, with the member and a third person in it.
 *
 * @return array{author: User, member: User, other: User, channel: Conversation}
 */
function notificationChannelFixture(): array
{
    ['admin' => $author, 'member' => $member, 'stack' => $stack] = stackFixture();
    $other = User::factory()->create(['stack_id' => $stack->id, 'name' => 'Olga Other']);
    $member->update(['name' => 'Mia Member']);

    $channel = app(CreateChannel::class)->handle($author, ChannelData::validateAndCreate(['name' => 'launch-'.uniqid(), 'visibility' => 'public']));
    app(JoinChannel::class)->handle($member, $channel->public_id);
    app(JoinChannel::class)->handle($other, $channel->public_id);

    return compact('author', 'member', 'other', 'channel');
}

function setNotifications(User $person, Conversation $conversation, ConversationNotifications $notifications): void
{
    app(SetConversationNotifications::class)->handle($person, $conversation, new SetConversationNotificationsData($notifications));
}

function postInChannel(User $author, Conversation $channel, string $body): void
{
    app(ReplyToConversation::class)->handle($author, $channel, ReplyToConversationData::from(['body' => $body]));
}

/**
 * @return list<int>
 */
function notifiedUserIds(): array
{
    return Event::dispatched(UserNotified::class)
        ->map(fn (array $event): int => $event[0]->userId)
        ->sort()
        ->values()
        ->all();
}

describe('message notifications', function (): void {
    beforeEach(fn () => Event::fake([UserNotified::class]));

    it('pops a new message up for everyone in the conversation but its author', function (): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();

        postInChannel($author, $channel, 'Release is out');

        expect(notifiedUserIds())->toBe([$member->id, $other->id]);
        Event::assertDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->body === 'Release is out'
            && $event->title === "{$author->name} in #{$channel->title}"
            && $event->url === '/inbox/'.$channel->public_id
            && $event->icon === 'message');
    });

    it('skips people who muted the conversation', function (): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();
        setNotifications($member, $channel, ConversationNotifications::Muted);

        postInChannel($author, $channel, 'Release is out');

        expect(notifiedUserIds())->toBe([$other->id]);
    });

    it('pops up only messages that tag people who chose mentions', function (): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();
        setNotifications($member, $channel, ConversationNotifications::Mentions);
        setNotifications($other, $channel, ConversationNotifications::Mentions);

        postInChannel($author, $channel, 'Release is out');
        postInChannel($author, $channel, '@Mia Member can you check it?');

        expect(notifiedUserIds())->toBe([$member->id]);
        Event::assertDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->icon === 'mention');
    });

    it('tags everyone in the conversation with a group tag', function (string $body): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();
        setNotifications($member, $channel, ConversationNotifications::Mentions);
        setNotifications($other, $channel, ConversationNotifications::Mentions);

        postInChannel($author, $channel, $body);

        expect(notifiedUserIds())->toBe([$member->id, $other->id]);
        Event::assertNotDispatched(UserNotified::class, fn (UserNotified $event): bool => $event->icon !== 'mention');
    })->with([
        'everyone' => '@everyone the release is out',
        'channel' => 'Heads up @Channel: the release is out',
    ]);

    it('still skips people who muted the conversation when everyone is tagged', function (): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();
        setNotifications($member, $channel, ConversationNotifications::Muted);

        postInChannel($author, $channel, '@everyone the release is out');

        expect(notifiedUserIds())->toBe([$other->id]);
    });

    it('takes @channel as a tag only in channels, and @everyone in chats too', function (): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $chat] = notificationChannelFixture();
        $chat->update(['kind' => ConversationKind::Chat, 'visibility' => null]);
        setNotifications($member, $chat, ConversationNotifications::Mentions);
        setNotifications($other, $chat, ConversationNotifications::Mentions);

        postInChannel($author, $chat, '@channel the release is out');

        expect(notifiedUserIds())->toBe([]);

        postInChannel($author, $chat, '@everyone the release is out');

        expect(notifiedUserIds())->toBe([$member->id, $other->id]);
    });

    it('does not take a longer word or an email address as a group tag', function (): void {
        ['author' => $author, 'member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();
        setNotifications($member, $channel, ConversationNotifications::Mentions);
        setNotifications($other, $channel, ConversationNotifications::Mentions);

        postInChannel($author, $channel, '@everyones mail is ops@channel.dev');

        expect(notifiedUserIds())->toBe([]);
    });

    it('keeps the setting per person', function (): void {
        ['member' => $member, 'other' => $other, 'channel' => $channel] = notificationChannelFixture();

        setNotifications($member, $channel, ConversationNotifications::Muted);

        expect($channel->participants()->where('user_id', $member->id)->value('notifications'))->toBe(ConversationNotifications::Muted)
            ->and($channel->participants()->where('user_id', $other->id)->value('notifications'))->toBe(ConversationNotifications::All);
    });
});
