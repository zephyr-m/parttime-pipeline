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
        Schema::create('telegram_outgoing_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_message_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('target_chat_id');
            $table->string('target_chat_username')->nullable();
            $table->bigInteger('reply_to_message_id')->nullable();
            $table->text('body');
            $table->string('status')->default('pending')->index();
            $table->bigInteger('sent_message_id')->nullable();
            $table->text('error')->nullable();
            $table->dateTime('sent_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_outgoing_messages');
    }
};
