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
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_set_id')->constrained()->cascadeOnDelete();
            $table->string('key', 64);
            $table->string('name');
            $table->string('color')->nullable()->comment('Hex colour e.g. #22C55E');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('type')->default('active')->comment('open | active | done');
            $table->timestamps();

            $table->index('status_set_id');
            $table->unique(['status_set_id', 'key']);
            $table->unique(['status_set_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
