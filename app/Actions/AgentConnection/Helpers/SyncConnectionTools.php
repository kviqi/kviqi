<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Enums\RoutinePermission;
use App\Models\AiConnection;
use App\Models\AiConnectionTool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Mcp\Client\Primitives\Tool;

/**
 * Stores the tools an outside server offers now. A tool it still offers keeps the mode an admin
 * gave it. A new one starts as Do it when the server marks it read-only, and Off otherwise, so
 * nothing that changes things runs until an admin turns it on. Tools it no longer offers go.
 */
class SyncConnectionTools
{
    /** The longest gateway name: `mcp__kviqi__` plus this stays within 64 characters, the shortest limit of the agent tools. */
    public const int MAX_GATEWAY_NAME_LENGTH = 52;

    /**
     * @param  array<int, Tool>  $tools
     */
    public function handle(AiConnection $connection, array $tools): void
    {
        DB::transaction(function () use ($connection, $tools): void {
            $existing = $connection->tools()->get()->keyBy('name');
            $taken = [];

            foreach ($tools as $tool) {
                $isReadOnly = ($tool->annotations['readOnlyHint'] ?? false) === true;
                $current = $existing->get($tool->name);
                $gatewayName = $this->gatewayName($connection->slug, $tool->name, $taken);
                $taken[] = $gatewayName;

                AiConnectionTool::query()->updateOrCreate(
                    ['connection_id' => $connection->id, 'name' => $tool->name],
                    [
                        'gateway_name' => $gatewayName,
                        'title' => $tool->title === null ? null : Str::limit($tool->title, 250),
                        'description' => $tool->description,
                        'input_schema' => $tool->inputSchema,
                        'is_read_only' => $isReadOnly,
                        'mode' => $current instanceof AiConnectionTool ? $current->mode : ($isReadOnly ? RoutinePermission::DoIt : RoutinePermission::AskFirst),
                    ],
                );
            }

            $connection->tools()->whereNotIn('name', array_map(fn (Tool $tool): string => $tool->name, $tools))->delete();
        });
    }

    /**
     * `<slug>__<tool>`, in lowercase letters, digits and underscores, which every agent tool
     * accepts, cut to fit and made unique within the connection.
     *
     * @param  list<string>  $taken
     */
    private function gatewayName(string $slug, string $tool, array $taken): string
    {
        $plain = Str::slug($tool, '_') ?: 'tool';
        $prefix = "{$slug}__";
        $name = $prefix.Str::limit($plain, self::MAX_GATEWAY_NAME_LENGTH - strlen($prefix), '');

        if (! in_array($name, $taken, true) && strlen($prefix.$plain) <= self::MAX_GATEWAY_NAME_LENGTH) {
            return $name;
        }

        $suffix = '_'.substr(hash('sha256', $tool), 0, 6);

        return $prefix.Str::limit($plain, self::MAX_GATEWAY_NAME_LENGTH - strlen($prefix) - strlen($suffix), '').$suffix;
    }
}
