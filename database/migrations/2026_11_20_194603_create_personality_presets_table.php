<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A workspace's personality presets: ready-made instructions for how an agent talks and behaves,
 * to start from when making or changing an agent. kviqi's own presets live in code.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('personality_presets', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 60);
            $table->text('instructions');
            $table->timestamps();

            $table->unique(['stack_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personality_presets');
    }
};
