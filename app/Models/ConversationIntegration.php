<?php

namespace App\Models;

use App\Models\Concerns\HashesToken;
use Database\Factories\ConversationIntegrationFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A tool connected to a channel. It posts as its own integration user, which holds its name and
 * picture, with a secret key, of which only the sha256 hash and the first characters are kept.
 * Revoking deletes the row; the tool's user and its messages stay.
 *
 * @property int $id
 * @property string $public_id
 * @property int $conversation_id
 * @property int $user_id
 * @property int|null $created_by
 * @property string $token_hash
 * @property string $token_prefix
 * @property Carbon|null $last_used_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ConversationIntegration extends Model
{
    /** @use HasFactory<ConversationIntegrationFactory> */
    use HasFactory, HashesToken;

    /**
     * What every key starts with, so it is easy to spot in code and logs.
     */
    public const string KEY_PREFIX = 'kvq_';

    /**
     * How many random characters follow the prefix.
     */
    public const int KEY_RANDOM_LENGTH = 40;

    /**
     * How many of the key's first characters are kept to tell keys apart in the list.
     */
    public const int SHOWN_PREFIX_LENGTH = 8;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * A new random key, which starts with `KEY_PREFIX`.
     */
    public static function newKey(): string
    {
        return self::KEY_PREFIX.Str::random(self::KEY_RANDOM_LENGTH);
    }

    /**
     * The key's first characters, kept to tell keys apart.
     */
    public static function shownPrefix(string $key): string
    {
        return substr($key, 0, self::SHOWN_PREFIX_LENGTH);
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * The integration user the tool posts as.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The person who connected the tool.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
