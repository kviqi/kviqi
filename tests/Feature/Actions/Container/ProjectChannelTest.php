<?php

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Container\CreateProjectChannel;
use App\Actions\Container\Data\LinkProjectChannelData;
use App\Actions\Container\GetProjectChannel;
use App\Actions\Container\LinkProjectChannel;
use App\Actions\Container\ListLinkableChannels;
use App\Actions\Container\UnlinkProjectChannel;
use App\Actions\Conversation\Data\ChannelData;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;

function createProjectChannelAs(User $person, Container $project, string $name = 'launch'): Conversation
{
    return app(CreateProjectChannel::class)->handle($person, $project, ChannelData::validateAndCreate([
        'name' => $name,
        'visibility' => 'private',
    ]));
}

function linkProjectChannelAs(User $person, Container $project, Conversation $channel): Conversation
{
    return app(LinkProjectChannel::class)->handle($person, $project, LinkProjectChannelData::from(['channel_public_id' => $channel->public_id]));
}

describe('a project\'s channel', function (): void {
    it('is made with the project\'s people in it', function (): void {
        ['admin' => $admin, 'member' => $member, 'container' => $project] = stackFixture();
        $project->users()->attach([$admin->id, $member->id]);

        $channel = createProjectChannelAs($admin, $project);

        expect($channel->fresh()->container_id)->toBe($project->id)
            ->and($channel->participants()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all())
            ->toBe(collect([$admin->id, $member->id])->sort()->values()->all());
    });

    it('is one per project', function (): void {
        ['admin' => $admin, 'container' => $project] = stackFixture();
        createProjectChannelAs($admin, $project);

        expectValidationError(fn () => createProjectChannelAs($admin, $project, 'another'), 'name');
    });

    it('can be a channel the person is in, in place of the one before', function (): void {
        ['admin' => $admin, 'container' => $project] = stackFixture();
        $before = createProjectChannelAs($admin, $project);
        $existing = Conversation::factory()->channel($admin)->create();

        linkProjectChannelAs($admin, $project, $existing);

        expect(app(GetProjectChannel::class)->handle($project)?->is($existing))->toBeTrue()
            ->and($before->fresh()->container_id)->toBeNull();
    });

    it('must be a channel the person is in', function (): void {
        ['admin' => $admin, 'member' => $member, 'container' => $project] = stackFixture();
        $theirs = Conversation::factory()->channel($member)->create();

        expectValidationError(fn () => linkProjectChannelAs($admin, $project, $theirs), 'channel_public_id');
    });

    it('cannot be taken from another project', function (): void {
        ['admin' => $admin, 'container' => $project, 'stack' => $stack, 'set' => $set] = stackFixture();
        $other = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $channel = createProjectChannelAs($admin, $other);

        expectValidationError(fn () => linkProjectChannelAs($admin, $project, $channel), 'channel_public_id');
    });

    it('comes off the project and keeps its messages when unlinked', function (): void {
        ['admin' => $admin, 'container' => $project] = stackFixture();
        $channel = createProjectChannelAs($admin, $project);

        app(UnlinkProjectChannel::class)->handle($project);

        expect($channel->fresh())->not->toBeNull()
            ->and($channel->fresh()->container_id)->toBeNull()
            ->and(app(GetProjectChannel::class)->handle($project))->toBeNull();
    });

    it('offers only the person\'s channels that belong to no project', function (): void {
        ['admin' => $admin, 'member' => $member, 'container' => $project] = stackFixture();
        createProjectChannelAs($admin, $project);
        $free = Conversation::factory()->channel($admin)->create(['title' => 'free']);
        Conversation::factory()->channel($member)->create(['title' => 'not-theirs']);

        expect(app(ListLinkableChannels::class)->handle($admin)->pluck('public_id')->all())->toBe([$free->public_id]);
    });

    it('names its project to an agent that answers in it', function (): void {
        $fixture = agentConversationFixture();
        $fixture['container']->update(['type' => ContainerType::Project]);
        $channel = Conversation::factory()->channel($fixture['user'])->create(['container_id' => $fixture['container']->id]);

        $run = app(QueueAgentRun::class)->inConversation($fixture['user'], $fixture['agent'], $channel, 'What is late?');

        expect($run->context_snapshot['project'])->toBe(['id' => $fixture['container']->public_id, 'name' => $fixture['container']->name]);
    });
});
