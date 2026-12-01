<?php

use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\RustTypes\GenerateRustTypes;
use App\Console\Commands\GenerateRustTypesCommand;
use Illuminate\Support\Str;

/**
 * The generated Rust source, rendered once per test run.
 */
function generatedRustTypes(): string
{
    static $output = null;

    return $output ??= app(GenerateRustTypes::class)->handle();
}

/**
 * The generated source with every line trimmed, so assertions do not depend on module depth.
 */
function normalizedRustTypes(): string
{
    return implode("\n", array_map(trim(...), explode("\n", generatedRustTypes())));
}

/**
 * The struct or enum generated for a PHP class, up to the blank line that ends it.
 */
function rustItemFor(string $class): string
{
    $marker = "/// `{$class}`\n";

    expect(normalizedRustTypes())->toContain($marker);

    return $marker.Str::before(Str::after(normalizedRustTypes(), $marker), "\n\n");
}

/**
 * The hand-written `Debug` impl generated for a struct.
 */
function rustDebugImplFor(string $structName): string
{
    $marker = "impl std::fmt::Debug for {$structName} {\n";

    expect(normalizedRustTypes())->toContain($marker);

    return $marker.Str::before(Str::after(normalizedRustTypes(), $marker), "\n\n");
}

describe('GenerateRustTypes', function (): void {
    it('matches the committed generated.rs exactly', function (): void {
        expect(file_get_contents(base_path(GenerateRustTypesCommand::OUTPUT_PATH)))
            ->toBe(generatedRustTypes());
    });

    it('renders the same output on every call', function (): void {
        $generateRustTypes = app(GenerateRustTypes::class);

        expect($generateRustTypes->handle())->toBe($generateRustTypes->handle());
    });

    it('sorts modules and the types inside each module', function (): void {
        $typesByModule = [];
        $currentModule = null;

        foreach (explode("\n", generatedRustTypes()) as $line) {
            if (preg_match('/^pub mod (\w+) \{$/', $line, $matches) === 1) {
                $currentModule = $matches[1];
                $typesByModule[$currentModule] = [];
            } elseif ($currentModule !== null && preg_match('/^    pub (?:struct|enum|type) (\w+)/', $line, $matches) === 1) {
                $typesByModule[$currentModule][] = $matches[1];
            }
        }

        unset($typesByModule['sync_protocol']);
        $moduleNames = array_keys($typesByModule);
        $sortedModuleNames = $moduleNames;
        sort($sortedModuleNames, SORT_STRING);

        expect($moduleNames)->toContain('agent', 'agent_run', 'enums')
            ->and($moduleNames)->toBe($sortedModuleNames);

        foreach ($typesByModule as $module => $typeNames) {
            $sortedTypeNames = $typeNames;
            sort($sortedTypeNames, SORT_STRING);

            expect($typeNames)->not->toBeEmpty("Module {$module} has no types")
                ->and($typeNames)->toBe($sortedTypeNames, "Types in module {$module} are not sorted");
        }
    });

    it('maps int to i64, a string-keyed array to serde_json::Value, a nullable to an Option with a serde default and type to r#type', function (): void {
        expect(rustItemFor('App\Actions\AgentRun\Data\AgentRunEventData'))
            ->toContain("pub seq: i64,\n")
            ->toContain("pub r#type: String,\n")
            ->toContain("pub payload: serde_json::Value,\n")
            ->toContain("#[serde(default)]\npub created_at: Option<String>,\n");
    });

    it('maps float to f64, keeping nullable floats optional', function (): void {
        expect(rustItemFor('App\Actions\Agent\Data\AgentData'))->toContain("pub total_cost_usd: f64,\n");

        expect(rustItemFor('App\Actions\AgentRun\Data\AgentRunData'))
            ->toContain("#[serde(default)]\npub cost_usd: Option<f64>,\n")
            ->toContain("#[serde(default)]\npub usage: Option<serde_json::Value>,\n");
    });

    it('maps lists of Data to Vec and references other modules through super', function (): void {
        expect(rustItemFor('App\Actions\AgentRun\Data\TaskAgentPanelData'))
            ->toContain("pub runs: Vec<AgentRunData>,\n")
            ->toContain("#[serde(default)]\npub agents: Option<Vec<super::agent::AgentData>>,\n");

        expect(rustItemFor('App\Actions\Agent\Data\AgentData'))
            ->toContain("pub kind: super::enums::AgentKind,\n")
            ->toContain("pub tools: Vec<String>,\n");
    });

    it('renames every string enum case to its value and falls back to Unknown', function (): void {
        expect(rustItemFor('App\Enums\AgentRunStatus'))
            ->toContain("pub enum AgentRunStatus {\n")
            ->toContain("#[serde(rename = \"queued\")]\nQueued,\n")
            ->toContain("#[serde(rename = \"cancelled\")]\nCancelled,\n")
            ->toContain("#[serde(other)]\nUnknown,\n");

        expect(rustItemFor('App\Enums\AiProvider'))
            ->toContain("#[serde(rename = \"openai\")]\nOpenAI,\n");
    });

    it('does not derive Debug for a struct with a secret field and redacts it', function (string $class, string $secretField): void {
        $structName = class_basename($class);

        expect(rustItemFor($class))
            ->toContain("#[derive(Clone, PartialEq, Serialize, Deserialize)]\npub struct {$structName} ")
            ->not->toContain('Debug');

        expect(rustDebugImplFor($structName))
            ->toContain("debug.field(\"{$secretField}\", &\"<redacted>\");\n")
            ->not->toContain("&self.{$secretField}");
    })->with([
        'token' => ['App\Actions\ApiToken\Data\CreateApiTokenResultData', 'token'],
        'device_code' => ['App\Actions\AgentRuntime\Data\PairingStartedData', 'device_code'],
        'runtime_token' => ['App\Actions\AgentRuntime\Data\PairingStatusData', 'runtime_token'],
        'a *_token suffix' => ['App\Actions\ApiToken\Data\CreateApiTokenResultData', 'api_token'],
        'api_key' => ['App\Actions\AiSettings\Data\UpdateAiSettingsData', 'api_key'],
        'password' => ['App\Actions\ApiToken\Data\IssueApiTokenData', 'password'],
        'two_factor_code' => ['App\Actions\ApiToken\Data\IssueApiTokenData', 'two_factor_code'],
    ]);

    it('prints the other fields of a struct with a secret field', function (): void {
        expect(rustDebugImplFor('PairingStartedData'))
            ->toContain("debug.field(\"user_code\", &self.user_code);\n")
            ->toContain("debug.finish()\n");
    });

    it('derives Debug for a struct without secret fields', function (): void {
        expect(rustItemFor('App\Actions\AgentRun\Data\AgentRunEventData'))
            ->toContain("#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]\npub struct AgentRunEventData ");

        expect(normalizedRustTypes())->not->toContain('impl std::fmt::Debug for AgentRunEventData');
    });
});

it('emits the sync protocol limits the server enforces', function (): void {
    $output = app(GenerateRustTypes::class)->handle();

    expect($output)->toEndWith("pub mod sync_protocol {\n"
        .'    pub const PROTOCOL_VERSION: i64 = '.SyncRuntime::PROTOCOL_VERSION.";\n"
        .'    pub const MAX_PAYLOAD_BYTES: usize = '.SyncRuntime::MAX_PAYLOAD_BYTES.";\n"
        .'    pub const MAX_EVENTS_PER_REPORT: usize = '.SyncRuntime::MAX_EVENTS_PER_REPORT.";\n"
        ."}\n");
});
