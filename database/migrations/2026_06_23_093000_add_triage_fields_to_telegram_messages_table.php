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
        Schema::table('telegram_messages', function (Blueprint $table) {
            $table->string('triage_status')->default('new')->index();
            $table->foreignId('opportunity_id')->nullable()->constrained()->nullOnDelete();
            $table->text('triage_note')->nullable();
            $table->dateTime('triaged_at')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telegram_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opportunity_id');
            $table->dropColumn(['triage_status', 'triage_note', 'triaged_at']);
        });
    }
};
