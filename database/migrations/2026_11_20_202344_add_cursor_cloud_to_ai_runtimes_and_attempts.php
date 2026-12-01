<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Runtimes kviqi's server works for itself, such as Cursor Cloud, beside the machines whose
 * daemons sync. Such a runtime keeps its provider's key, encrypted, and has no daemon token, and
 * each attempt on it keeps the ids of the agent and run it started there.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_runtimes', function (Blueprint $table) {
            $table->string('kind', 32)->default('machine')->after('name');
            $table->text('provider_key')->nullable()->after('kind');
            $table->string('token_hash', 64)->nullable()->change();
        });

        Schema::table('ai_run_attempts', function (Blueprint $table) {
            $table->string('provider_agent_id', 128)->nullable();
            $table->string('provider_run_id', 128)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_run_attempts', function (Blueprint $table) {
            $table->dropColumn(['provider_agent_id', 'provider_run_id']);
        });

        Schema::table('ai_runtimes', function (Blueprint $table) {
            $table->dropColumn(['kind', 'provider_key']);
            $table->string('token_hash', 64)->nullable(false)->change();
        });
    }
};
