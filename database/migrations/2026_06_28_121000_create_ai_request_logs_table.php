<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_message_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('telegram_ai_suggestion_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider')->index();
            $table->string('model')->nullable()->index();
            $table->string('status')->default('running')->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->jsonb('request_payload')->nullable();
            $table->text('response_body')->nullable();
            $table->jsonb('response_json')->nullable();
            $table->jsonb('parsed_payload')->nullable();
            $table->text('error')->nullable();
            $table->dateTime('started_at')->index();
            $table->dateTime('finished_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_request_logs');
    }
};
