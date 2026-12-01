<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A run's latest event of one type (`AiRun::latestProgressEvent`, `latestMessageEvent`)
     * is read on every run list, so look it up by run, type and id.
     */
    public function up(): void
    {
        Schema::table('ai_run_events', function (Blueprint $table) {
            $table->index(['run_id', 'type', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_run_events', function (Blueprint $table) {
            $table->dropIndex(['run_id', 'type', 'id']);
        });
    }
};
