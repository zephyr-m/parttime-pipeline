<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_ai_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_message_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('heuristic')->index();
            $table->string('status')->default('pending')->index();
            $table->string('suggested_status')->index();
            $table->unsignedTinyInteger('confidence')->default(50);
            $table->text('reason')->nullable();
            $table->string('title')->nullable();
            $table->string('client_name')->nullable();
            $table->string('format')->nullable();
            $table->string('rate_type')->nullable();
            $table->unsignedInteger('rate_amount')->nullable();
            $table->string('currency', 8)->nullable();
            $table->string('urgency')->nullable();
            $table->string('next_action')->nullable();
            $table->text('notes')->nullable();
            $table->jsonb('extracted')->nullable();
            $table->dateTime('reviewed_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_ai_suggestions');
    }
};
