<?php

use App\Actions\Stack\ChangeStackUserRole;
use App\Actions\Stack\Data\ChangeStackUserRoleData;
use App\Enums\StackRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

function changeStackUserRole(User $admin, User $member, StackRole $role): void
{
    app(ChangeStackUserRole::class)->handle($admin, ChangeStackUserRoleData::from([
        'email' => $member->email,
        'stack_role' => $role->value,
    ]));
}

describe('ChangeStackUserRole', function (): void {
    it('makes a member an admin', function (): void {
        $fixture = stackFixture();

        changeStackUserRole($fixture['admin'], $fixture['member'], StackRole::Admin);

        expect($fixture['member']->fresh()->stack_role)->toBe(StackRole::Admin);
    });

    it('lets an admin step down when another admin is left', function (): void {
        $fixture = stackFixture();
        changeStackUserRole($fixture['admin'], $fixture['member'], StackRole::Admin);

        changeStackUserRole($fixture['admin'], $fixture['admin'], StackRole::Member);

        expect($fixture['admin']->fresh()->stack_role)->toBe(StackRole::Member);
    });

    it('keeps the last admin an admin', function (): void {
        $fixture = stackFixture();

        expect(fn () => changeStackUserRole($fixture['admin'], $fixture['admin'], StackRole::Member))
            ->toThrow(ValidationException::class, 'Make someone else an admin first.');

        expect($fixture['admin']->fresh()->stack_role)->toBe(StackRole::Admin);
    });

    it('does not let a member change roles', function (): void {
        $fixture = stackFixture();

        expect(fn () => changeStackUserRole($fixture['member'], $fixture['member'], StackRole::Admin))
            ->toThrow(ValidationException::class, 'Only stack administrators can manage members.');
    });
});
