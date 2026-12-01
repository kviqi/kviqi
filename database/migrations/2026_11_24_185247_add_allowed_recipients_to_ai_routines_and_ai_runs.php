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
        Schema::table('ai_routines', function (Blueprint $table) {
            $table->json('allowed_recipients')->nullable()->after('permissions');
        });

        Schema::table('ai_runs', function (Blueprint $table) {
            $table->json('allowed_recipients')->nullable()->after('tool_modes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->dropColumn('allowed_recipients');
        });

        Schema::table('ai_routines', function (Blueprint $table) {
            $table->dropColumn('allowed_recipients');
        });
    }
};
