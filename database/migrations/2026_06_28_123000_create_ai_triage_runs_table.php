<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_triage_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('queued')->index();
            $table->string('provider')->nullable()->index();
            $table->string('model')->nullable()->index();
            $table->string('source_status')->default('new')->index();
            $table->unsignedSmallInteger('limit')->default(25);
            $table->unsignedSmallInteger('total')->default(0);
            $table->unsignedSmallInteger('processed')->default(0);
            $table->unsignedSmallInteger('created')->default(0);
            $table->unsignedSmallInteger('failed')->default(0);
            $table->foreignId('current_telegram_message_id')->nullable()->constrained('telegram_messages')->nullOnDelete();
            $table->text('last_error')->nullable();
            $table->dateTime('started_at')->nullable()->index();
            $table->dateTime('finished_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_triage_runs');
    }
};
