<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use Database\Factories\StackGitHubAppFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The stack's own kviqi GitHub App, made from GitHub's app manifest flow. Shared agents push and
 * open pull requests as its bot, with a short-lived installation token for each run. The app is
 * private to the account that owns it, so only that account can install it.
 *
 * @property int $id
 * @property int $stack_id
 * @property int $app_id
 * @property string $slug
 * @property string $name
 * @property string $owner_login
 * @property string|null $private_key the decrypted PEM key, or null when it can no longer be decrypted
 * @property int|null $bot_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('stack_github_apps')]
#[Hidden(['private_key'])]
#[Unguarded]
class StackGitHubApp extends Model
{
    /** @use HasFactory<StackGitHubAppFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'app_id' => 'integer',
            'bot_user_id' => 'integer',
            'private_key' => LenientEncrypted::class,
        ];
    }

    /**
     * The bot's name on GitHub, which commits and pull requests show.
     */
    public function botName(): string
    {
        return $this->slug.'[bot]';
    }

    /**
     * The bot's noreply email. With the bot's user id GitHub links commits to the bot.
     */
    public function botEmail(): string
    {
        $prefix = $this->bot_user_id === null ? '' : $this->bot_user_id.'+';

        return $prefix.$this->botName().'@users.noreply.github.com';
    }

    /**
     * The app's public page on GitHub.
     */
    public function appUrl(): string
    {
        return 'https://github.com/apps/'.$this->slug;
    }

    /**
     * Where an admin installs the app on their account and picks its repositories.
     */
    public function installUrl(): string
    {
        return $this->appUrl().'/installations/new';
    }
}
