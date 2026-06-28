<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->index();
            $table->string('model_id');
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('context_length')->nullable();
            $table->string('prompt_price')->nullable();
            $table->string('completion_price')->nullable();
            $table->boolean('is_free')->default(false)->index();
            $table->boolean('is_enabled')->default(false)->index();
            $table->jsonb('raw')->nullable();
            $table->dateTime('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['provider', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
