<?php

use App\Enums\AgentKind;
use App\Enums\StatusType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lane rules: for each agent in a project, the lane it listens on, whether it then starts only
 * when assigned, and the lanes it moves a task into when it starts, when it is done, and (for a
 * code review agent) when it asks for changes. They replace the project's one setting for every
 * agent, so a project that had changed that setting gets the same rule for each of its stack's
 * agents that moved tasks, which every kind but code review did. A run also keeps a code
 * review's verdict.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agent_lane_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->string('listen_status_key', 64)->nullable();
            $table->boolean('only_when_assigned')->default(false);
            $table->string('start_status_key', 64)->nullable();
            $table->string('done_status_key', 64)->nullable();
            $table->string('changes_status_key', 64)->nullable();
            $table->timestamps();

            $table->unique(['container_id', 'agent_id']);
            $table->index(['container_id', 'listen_status_key']);
        });

        Schema::table('ai_runs', function (Blueprint $table) {
            $table->string('review_verdict', 32)->nullable()->after('summary');
        });

        $this->carryOverProjectSettings();

        Schema::table('containers', function (Blueprint $table) {
            $table->dropColumn(['agent_moves_tasks', 'agent_start_status_key', 'agent_done_status_key']);
        });
    }

    /**
     * Reverse the migrations. The project setting comes back as it was by default.
     */
    public function down(): void
    {
        Schema::table('containers', function (Blueprint $table) {
            $table->boolean('agent_moves_tasks')->default(true)->after('default_view');
            $table->string('agent_start_status_key', 64)->nullable()->after('agent_moves_tasks');
            $table->string('agent_done_status_key', 64)->nullable()->after('agent_start_status_key');
        });

        Schema::table('ai_runs', function (Blueprint $table) {
            $table->dropColumn('review_verdict');
        });

        Schema::dropIfExists('agent_lane_rules');
    }

    /**
     * A project left on the default (agents move tasks, to the first in-progress status, and
     * leave them when done) needs no rule: an agent without one does that. Any other gets a rule
     * for each agent that moved its tasks, saying what the project said.
     */
    private function carryOverProjectSettings(): void
    {
        $now = now();

        DB::table('containers')
            ->where(fn ($changed) => $changed
                ->where('agent_moves_tasks', false)
                ->orWhereNotNull('agent_start_status_key')
                ->orWhereNotNull('agent_done_status_key'))
            ->orderBy('id')
            ->get(['id', 'stack_id', 'status_set_id', 'agent_moves_tasks', 'agent_start_status_key', 'agent_done_status_key'])
            ->each(function (object $container) use ($now): void {
                $moves = (bool) $container->agent_moves_tasks;
                $start = $container->agent_start_status_key ?? DB::table('statuses')
                    ->where('status_set_id', $container->status_set_id)
                    ->where('type', StatusType::Active->value)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->value('key');

                $rows = DB::table('ai_agents')
                    ->where('stack_id', $container->stack_id)
                    ->whereNull('deleted_at')
                    ->where('kind', '!=', AgentKind::CodeReview->value)
                    ->pluck('id')
                    ->map(fn (int $agentId): array => [
                        'container_id' => $container->id,
                        'agent_id' => $agentId,
                        'only_when_assigned' => false,
                        'start_status_key' => $moves ? $start : null,
                        'done_status_key' => $moves ? $container->agent_done_status_key : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                    ->all();

                if ($rows !== []) {
                    DB::table('agent_lane_rules')->insert($rows);
                }
            });
    }
};
