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
        Schema::create('stack_github_apps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('app_id');
            $table->string('slug');
            $table->string('name');
            $table->string('owner_login');
            $table->text('private_key');
            $table->unsignedBigInteger('bot_user_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stack_github_apps');
    }
};
