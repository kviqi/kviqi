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
        Schema::create('stack_greptile_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('api_key')->nullable();
            $table->timestamp('api_key_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::table('task_pull_requests', function (Blueprint $table) {
            $table->string('greptile_review_id')->nullable();
            $table->string('greptile_status')->nullable();
            $table->string('greptile_skip_reason')->nullable();
            $table->string('greptile_failure_reason')->nullable();
            $table->unsignedTinyInteger('greptile_confidence_score')->nullable();
            $table->string('greptile_risk_level')->nullable();
            $table->unsignedInteger('greptile_findings_count')->nullable();
            $table->unsignedInteger('greptile_blocking_findings_count')->nullable();
            $table->timestamp('greptile_synced_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_pull_requests', function (Blueprint $table) {
            $table->dropColumn([
                'greptile_review_id',
                'greptile_status',
                'greptile_skip_reason',
                'greptile_failure_reason',
                'greptile_confidence_score',
                'greptile_risk_level',
                'greptile_findings_count',
                'greptile_blocking_findings_count',
                'greptile_synced_at',
            ]);
        });

        Schema::dropIfExists('stack_greptile_settings');
    }
};
