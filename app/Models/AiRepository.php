<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiRepositoryFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A GitHub repository that agents in linked containers may work on.
 *
 * The setup and test commands live here, never in a file in the repository, because an
 * agent or a pull request could change that file.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property string $name
 * @property string|null $remote_url
 * @property string $default_branch
 * @property list<string> $setup_commands
 * @property list<string> $test_commands
 * @property string|null $webhook_secret the decrypted GitHub webhook secret, or null when none is set or it can no longer be decrypted
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Hidden(['webhook_secret'])]
#[Unguarded]
class AiRepository extends Model
{
    /** @use HasFactory<AiRepositoryFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setup_commands' => 'array',
            'test_commands' => 'array',
            'webhook_secret' => LenientEncrypted::class,
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * The remote to clone: the one set on the repository, or GitHub's HTTPS remote for its name.
     */
    public function cloneUrl(): string
    {
        return filled($this->remote_url) ? $this->remote_url : $this->gitHubHttpsUrl();
    }

    /**
     * The remote over HTTPS. The runtime clones with the owner's `gh` login, so an SSH remote,
     * which can only point at github.com, becomes the same repository's HTTPS address.
     */
    public function httpsCloneUrl(): string
    {
        $cloneUrl = $this->cloneUrl();

        return str_starts_with($cloneUrl, 'https://') ? $cloneUrl : $this->gitHubHttpsUrl();
    }

    private function gitHubHttpsUrl(): string
    {
        return "https://github.com/{$this->name}.git";
    }

    /**
     * A new random webhook secret for signing GitHub webhook deliveries with HMAC-SHA256.
     */
    public static function newWebhookSecret(): string
    {
        return 'whsec_'.bin2hex(random_bytes(24));
    }

    /**
     * Whether a readable webhook secret is stored on this repository.
     */
    public function hasWebhookSecret(): bool
    {
        return filled($this->webhook_secret);
    }

    /**
     * The GitHub webhook URL for this repository.
     */
    public function webhookUrl(): string
    {
        return route('api.hooks.github.repository', ['repositoryPublicId' => $this->public_id]);
    }

    /**
     * The containers this repository is linked to.
     *
     * @return HasMany<ContainerRepository, $this>
     */
    public function containerLinks(): HasMany
    {
        return $this->hasMany(ContainerRepository::class, 'repository_id');
    }

    /**
     * GitHub issue label triggers configured for this repository.
     *
     * @return HasMany<GitHubIssueTrigger, $this>
     */
    public function issueTriggers(): HasMany
    {
        return $this->hasMany(GitHubIssueTrigger::class, 'repository_id');
    }

    /**
     * GitHub CI failure triggers configured for this repository.
     *
     * @return HasMany<GitHubCiTrigger, $this>
     */
    public function ciTriggers(): HasMany
    {
        return $this->hasMany(GitHubCiTrigger::class, 'repository_id');
    }
}
