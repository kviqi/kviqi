<?php

namespace App\Actions\CursorCloud;

use App\Actions\AgentRuntime\Helpers\GenerateAgentRuntimePublicId;
use App\Actions\CursorCloud\Data\AddCursorCloudData;
use App\Actions\CursorCloud\Helpers\CursorCloudClient;
use App\Enums\RuntimeKind;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AddCursorCloud
{
    /** The tool a Cursor Cloud runtime offers its agents. */
    public const string TOOL = 'cursor-cloud';

    public function __construct(
        private readonly CursorCloudClient $cursor,
        private readonly GenerateAgentRuntimePublicId $generatePublicId,
    ) {}

    /**
     * Add Cursor Cloud as a place to run coding agents, with a Cursor API key Cursor accepts:
     * the person's own or, shared, their stack's. It's a runtime kviqi's server works for, so
     * agents pick it like a machine. Callers check `pair-runtimes`, or `share-runtimes` for a
     * shared one.
     *
     * @throws ValidationException when Cursor doesn't accept the key
     */
    public function handle(User $person, AddCursorCloudData $data): AiRuntime
    {
        $key = trim($data->api_key);
        $me = $this->cursor->me($key);

        if ($me === null) {
            throw ValidationException::withMessages([
                'api_key' => ["Cursor didn't accept that key: ".($this->cursor->lastError ?? 'no answer').' Create one at cursor.com/dashboard, under API Keys.'],
            ]);
        }

        $account = collect([$me['userEmail'] ?? null, $me['apiKeyName'] ?? null])->first(fn (mixed $name): bool => is_string($name));

        return AiRuntime::create([
            'public_id' => $this->generatePublicId->handle(),
            'stack_id' => $person->stack_id,
            'owner_user_id' => $person->id,
            'is_shared' => $data->shared,
            'name' => $account === null ? 'Cursor Cloud' : "Cursor Cloud ({$account})",
            'kind' => RuntimeKind::CursorCloud,
            'provider_key' => $key,
            'capabilities' => ['tools' => [['id' => self::TOOL, 'version' => null]]],
        ]);
    }
}
