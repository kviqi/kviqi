<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->foreignId('routine_id')->nullable()->after('conversation_id')->constrained('ai_routines')->nullOnDelete();
            $table->foreignId('scope_container_id')->nullable()->after('routine_id')->constrained('containers')->nullOnDelete();
            $table->json('tool_modes')->nullable()->after('scope_container_id');
            $table->index(['routine_id', 'status']);
            $table->index('scope_container_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->dropIndex(['routine_id', 'status']);
            $table->dropIndex(['scope_container_id']);
            $table->dropColumn('tool_modes');
            $table->dropConstrainedForeignId('scope_container_id');
            $table->dropConstrainedForeignId('routine_id');
        });
    }
};
