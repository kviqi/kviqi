<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The most one run of an agent on an API machine may cost before it stops; null for the
     * default (`ApiRunLimits::DEFAULT_COST_CAP_USD`).
     */
    public function up(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->decimal('run_cost_cap_usd', 8, 2)->nullable()->after('model');
        });
    }

    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn('run_cost_cap_usd');
        });
    }
};
