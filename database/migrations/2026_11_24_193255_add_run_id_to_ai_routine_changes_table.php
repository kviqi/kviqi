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
        Schema::table('ai_routine_changes', function (Blueprint $table) {
            $table->foreignId('run_id')->nullable()->after('user_id')->constrained('ai_runs')->nullOnDelete();
            $table->index('run_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_routine_changes', function (Blueprint $table) {
            $table->dropIndex(['run_id']);
            $table->dropConstrainedForeignId('run_id');
        });
    }
};
