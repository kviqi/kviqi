<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Planning and research agents become one general agent kind, which can use the web and never
 * touches code. What a general agent does comes from its instructions and skills. Runs already
 * queued keep the kind they were queued with in their snapshot, so those change too. Only a
 * runtime from 0.7.0 gives a general agent the web; an older one runs it without.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('ai_agents')->whereIn('kind', ['planning', 'research'])->update(['kind' => 'general']);

        $this->changeRunKinds(['planning', 'research'], 'general');
    }

    /**
     * Reverse the migrations. Which general agents were planning ones isn't kept, so they all
     * become research agents, the kind that had the web.
     */
    public function down(): void
    {
        DB::table('ai_agents')->where('kind', 'general')->update(['kind' => 'research']);

        $this->changeRunKinds(['general'], 'research');
    }

    /**
     * Set the kind in each run's agent snapshot that has one of `$from`.
     *
     * @param  list<string>  $from
     */
    private function changeRunKinds(array $from, string $to): void
    {
        DB::table('ai_runs')->whereIn('agent_snapshot->kind', $from)->update(['agent_snapshot->kind' => $to]);
    }
};
