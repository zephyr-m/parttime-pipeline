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
        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('client_name')->nullable();
            $table->string('source')->nullable();
            $table->text('source_url')->nullable();
            $table->string('contact_name')->nullable();
            $table->text('contact_url')->nullable();
            $table->string('format')->default('part_time');
            $table->unsignedSmallInteger('hours_per_week')->nullable();
            $table->string('rate_type')->default('monthly');
            $table->unsignedInteger('rate_amount')->nullable();
            $table->string('currency', 8)->default('KZT');
            $table->string('timezone')->nullable();
            $table->string('urgency')->default('normal');
            $table->string('status')->default('found')->index();
            $table->string('next_action')->nullable();
            $table->dateTime('follow_up_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
