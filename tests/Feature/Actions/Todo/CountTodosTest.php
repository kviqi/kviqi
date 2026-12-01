<?php

use App\Actions\Todo\CountTodos;
use App\Models\Todo;
use App\Models\User;

describe('CountTodos action', function (): void {
    it('counts the person\'s open todos in the Active and Upcoming views', function (): void {
        $user = User::factory()->create();
        Todo::factory()->count(2)->create(['user_id' => $user->id]);
        Todo::factory()->create(['user_id' => $user->id, 'remind_at' => now()->subHour()]);
        Todo::factory()->snoozed()->create(['user_id' => $user->id]);
        Todo::factory()->completed()->create(['user_id' => $user->id]);
        Todo::factory()->completed()->snoozed()->create(['user_id' => $user->id]);
        Todo::factory()->snoozed()->create();
        Todo::factory()->create();

        $counts = app(CountTodos::class)->handle($user);

        expect($counts->active)->toBe(3);
        expect($counts->upcoming)->toBe(1);
    });
});
