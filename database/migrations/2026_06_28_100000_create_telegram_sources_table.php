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
        Schema::create('telegram_sources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('source')->unique();
            $table->string('username')->nullable()->index();
            $table->bigInteger('chat_id')->nullable()->index();
            $table->boolean('is_enabled')->default(true)->index();
            $table->unsignedSmallInteger('import_limit')->nullable();
            $table->dateTime('last_collected_at')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_sources');
    }
};
