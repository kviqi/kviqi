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
        Schema::create('sprint_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 8)->unique();
            $table->string('name');
            $table->foreignId('status_set_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('length_days')->default(14);
            $table->timestamps();

            $table->unique(['stack_id', 'name']);
            $table->index('stack_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sprint_series');
    }
};
