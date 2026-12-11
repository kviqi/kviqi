<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use App\Enums\MailProvider;
use Database\Factories\StackMailSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Per-stack outgoing mail configuration for routine emails (own SMTP server or Resend account).
 *
 * @property int $id
 * @property int $stack_id
 * @property MailProvider $provider
 * @property string $from_address
 * @property string|null $from_name
 * @property string|null $host
 * @property int|null $port
 * @property string|null $scheme
 * @property string|null $username
 * @property string|null $secret the decrypted SMTP password or Resend API key, or null when none is stored or it can no longer be decrypted
 * @property Carbon|null $verified_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('stack_mail_settings')]
#[Hidden(['secret'])]
#[Unguarded]
class StackMailSetting extends Model
{
    /** @use HasFactory<StackMailSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => MailProvider::class,
            'port' => 'integer',
            'secret' => LenientEncrypted::class,
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Whether a readable secret (SMTP password or Resend API key) is stored.
     */
    public function hasSecret(): bool
    {
        return filled($this->secret);
    }

    /**
     * Whether a secret is stored that can no longer be decrypted (for example after the app key changed).
     */
    public function isSecretUnreadable(): bool
    {
        return filled($this->getAttributes()['secret'] ?? null) && $this->secret === null;
    }

    /**
     * Whether these settings can be used to send routine emails right now.
     */
    public function isUsable(): bool
    {
        if ($this->isSecretUnreadable() || blank($this->from_address)) {
            return false;
        }

        return match ($this->provider) {
            MailProvider::Resend => $this->hasSecret(),
            MailProvider::Smtp => filled($this->host) && $this->port !== null,
        };
    }

    /**
     * @return BelongsTo<Stack, $this>
     */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }
}
