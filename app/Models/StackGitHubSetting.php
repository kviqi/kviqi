<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use Database\Factories\StackGitHubSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The stack's read-only GitHub token, used to read pull request status, reviews and checks.
 *
 * @property int $id
 * @property int $stack_id
 * @property string|null $token the decrypted token, or null when none is stored or it can no longer be decrypted
 * @property string|null $token_login
 * @property Carbon|null $token_verified_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('stack_github_settings')]
#[Hidden(['token'])]
#[Unguarded]
class StackGitHubSetting extends Model
{
    /** @use HasFactory<StackGitHubSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => LenientEncrypted::class,
            'token_verified_at' => 'datetime',
        ];
    }

    /**
     * Whether a token is stored that can no longer be decrypted (for example after the app key changed).
     */
    public function isTokenUnreadable(): bool
    {
        return filled($this->getAttributes()['token'] ?? null) && $this->token === null;
    }
}
