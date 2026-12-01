<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where an agent moves a task when it picks it up and when it finishes it. Each is the key
     * of a status in the container's set. With no start status, an agent moves the task to the
     * set's first in-progress (active) status; with no done status, it leaves the task where it is.
     */
    public function up(): void
    {
        Schema::table('containers', function (Blueprint $table) {
            $table->boolean('agent_moves_tasks')->default(true)->after('default_view');
            $table->string('agent_start_status_key', 64)->nullable()->after('agent_moves_tasks');
            $table->string('agent_done_status_key', 64)->nullable()->after('agent_start_status_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('containers', function (Blueprint $table) {
            $table->dropColumn(['agent_moves_tasks', 'agent_start_status_key', 'agent_done_status_key']);
        });
    }
};
