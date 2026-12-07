<?php

use App\Actions\Conversation\ListAttachedTasks;
use App\Enums\ContainerVisibility;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;

describe('ListAttachedTasks action', function (): void {
    it('lists the tasks the chat is about that the person can see, oldest first, with their status', function (): void {
        $fixture = agentTaskFixture(function (array $fixture): User {
            $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
            $fixture['container']->users()->attach($member);

            return $member;
        });
        $later = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $deleted = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $hidden = secondaryTaskContainerFixture($fixture['stack']);
        $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
        $hiddenTask = Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create();
        $chat = Conversation::factory()->chat($fixture['owner'], $fixture['agent']->user)->create();
        $chat->attachedTasks()->attach([$later->id, $hiddenTask->id, $deleted->id, $fixture['task']->id]);
        $deleted->delete();

        $listed = app(ListAttachedTasks::class)->handle($fixture['owner'], $chat);

        expect($listed->pluck('public_id')->all())->toBe([$fixture['task']->public_id, $later->public_id]);
        expect($listed->first()->title)->toBe('Pick a database');
        expect($listed->first()->status->name)->toBe($fixture['open']->name);
    });
});
