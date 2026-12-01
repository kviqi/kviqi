<?php

use App\Actions\Stack\Data\RegisterStackData;
use App\Actions\Stack\RegisterStack;
use App\Enums\ContainerType;
use App\Enums\StackRole;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('RegisterStack action', function (): void {
    it('atomically creates stack, admin user, default status set, backlog container, and token', function (): void {
        $email = uniqid().'@register-stack.test';

        $data = RegisterStackData::from([
            'stack_name' => 'Acme Corp',
            'name' => 'Jane Admin',
            'email' => $email,
            'password' => 'password123',
        ]);

        $result = app(RegisterStack::class)->handle($data);

        expect($result->token)->not->toBeEmpty();
        expect($result->user->name)->toBe('Jane Admin');
        expect($result->stack->name)->toBe('Acme Corp');
        expect($result->stack->public_id)->toHaveLength(6);
        expect($result->default_container->name)->toBe('Backlog');
        expect($result->default_container->type)->toBe(ContainerType::List);
        expect($result->default_container->public_id)->toHaveLength(8);

        $user = User::query()->where('email', $email)->first();
        expect($user)->not->toBeNull();
        expect($user->stack_role)->toBe(StackRole::Admin);
        expect($user->stack_id)->toBe(Stack::query()->where('public_id', $result->stack->public_id)->value('id'));

        $statusSet = StatusSet::with('statuses')->where('stack_id', Stack::query()->where('public_id', $result->stack->public_id)->value('id'))->first();
        expect($statusSet)->not->toBeNull();
        expect($statusSet->name)->toBe('Default');
        expect($statusSet->key)->toBe('default');
        expect($statusSet->statuses)->toHaveCount(3);
        expect($statusSet->statuses->pluck('type')->map->value)->toContain(
            StatusType::Open->value,
            StatusType::Active->value,
            StatusType::Done->value,
        );

        $container = Container::query()->where('public_id', $result->default_container->public_id)->first();
        expect($container)->not->toBeNull();
        expect($container->stack_id)->toBe(Stack::query()->where('public_id', $result->stack->public_id)->value('id'));
        expect($container->users()->where('users.id', $user->id)->exists())->toBeTrue();

        expect(Stack::query()->where('name', 'Acme Corp')->exists())->toBeTrue();
    });

    it('rejects duplicate email with a validation error on email', function (): void {
        $email = uniqid().'@duplicate.test';
        User::factory()->create(['email' => $email]);

        expectValidationError(
            fn () => RegisterStackData::validate([
                'stack_name' => 'Another Stack',
                'name' => 'Someone',
                'email' => $email,
                'password' => 'password123',
            ]),
            'email',
        );
    });

    it('fails validation when required fields are missing', function (): void {
        expect(fn () => RegisterStackData::validateAndCreate([]))
            ->toThrow(ValidationException::class);
    });
});
