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
        Schema::create('telegram_messages', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('chat_id');
            $table->string('chat_username')->nullable()->index();
            $table->string('chat_title')->nullable();
            $table->bigInteger('message_id');
            $table->text('message_url')->nullable();
            $table->bigInteger('author_id')->nullable();
            $table->string('author_name')->nullable();
            $table->text('text')->nullable();
            $table->jsonb('raw')->nullable();
            $table->dateTime('posted_at')->index();
            $table->dateTime('collected_at')->index();
            $table->timestamps();

            $table->unique(['chat_id', 'message_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_messages');
    }
};
