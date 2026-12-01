<?php

namespace App\Actions\Activity;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OpenActivity
{
    public function __construct(
        private readonly MarkActivityRead $markActivityRead,
    ) {}

    /**
     * Mark one of the person's lines read and return where it leads.
     *
     * @throws ModelNotFoundException when it is not theirs
     */
    public function handle(User $user, string $id): string
    {
        return $this->markActivityRead->handle($user, $id)->data['url'];
    }
}
