<?php

namespace Database\Factories;

use App\Actions\Bookmark\Helpers\GenerateBookmarkPublicId;
use App\Enums\BookmarkKind;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bookmark>
 */
class BookmarkFactory extends Factory
{
    /**
     * A bookmark of a new container, in the stack of a new person.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateBookmarkPublicId::class)->handle(),
            'user_id' => User::factory(),
            'stack_id' => fn (array $attributes) => User::query()->whereKey($attributes['user_id'])->value('stack_id'),
            'bookmarkable_type' => BookmarkKind::Container->value,
            'bookmarkable_id' => fn (array $attributes) => Container::factory()->create(['stack_id' => $attributes['stack_id']])->id,
            'sort_order' => 0,
        ];
    }

    /**
     * This person's bookmark of a container, a sprint series or a conversation, in the person's stack.
     */
    public function of(User $user, Container|Conversation|SprintSeries $target): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'stack_id' => $user->stack_id,
            'bookmarkable_type' => $target->getMorphClass(),
            'bookmarkable_id' => $target->id,
        ]);
    }
}
