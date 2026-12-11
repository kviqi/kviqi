<?php

use App\Enums\EmailNotificationMode;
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
        Schema::create('user_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('email_assigned')->default(false);
            $table->boolean('email_mentioned')->default(false);
            $table->boolean('email_replied')->default(false);
            $table->boolean('email_agent_waiting')->default(false);
            $table->string('email_mode', 24)->default(EmailNotificationMode::Batched->value);
            $table->unsignedTinyInteger('digest_hour')->default(8);
            $table->string('digest_timezone', 64)->default('UTC');
            $table->timestamp('last_digest_sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_notification_settings');
    }
};
