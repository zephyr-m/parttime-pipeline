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
        Schema::create('system_command_runs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('command');
            $table->string('status')->default('running')->index();
            $table->integer('exit_code')->nullable();
            $table->longText('output')->nullable();
            $table->longText('error_output')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->dateTime('started_at')->index();
            $table->dateTime('finished_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_command_runs');
    }
};
