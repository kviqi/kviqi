<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A shared machine belongs to its stack: every agent on it is a shared agent. A pairing
     * carries the choice until the machine redeems it.
     */
    public function up(): void
    {
        Schema::table('ai_runtimes', function (Blueprint $table) {
            $table->boolean('is_shared')->default(false)->after('owner_user_id');
        });

        Schema::table('ai_runtime_pairings', function (Blueprint $table) {
            $table->boolean('is_shared')->default(false)->after('approved_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_runtimes', function (Blueprint $table) {
            $table->dropColumn('is_shared');
        });

        Schema::table('ai_runtime_pairings', function (Blueprint $table) {
            $table->dropColumn('is_shared');
        });
    }
};
