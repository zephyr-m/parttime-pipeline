<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE opportunities ALTER COLUMN status SET DEFAULT 'new'");

        DB::table('opportunities')
            ->whereIn('status', ['found'])
            ->update(['status' => 'new']);

        DB::table('opportunities')
            ->whereIn('status', ['brief_received', 'call_scheduled', 'negotiation', 'active_trial', 'paused'])
            ->update(['status' => 'waiting_me']);

        DB::table('opportunities')
            ->whereIn('status', ['contacted', 'proposal_sent'])
            ->update(['status' => 'resume_sent']);

        DB::table('opportunities')
            ->whereIn('status', ['no_response'])
            ->update(['status' => 'waiting_them']);

        DB::table('opportunities')
            ->whereIn('status', ['won', 'not_relevant', 'rejected', 'not_fit', 'closed', 'lost'])
            ->update(['status' => 'waiting_them']);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE opportunities ALTER COLUMN status SET DEFAULT 'found'");

        DB::table('opportunities')
            ->where('status', 'new')
            ->update(['status' => 'found']);

        DB::table('opportunities')
            ->where('status', 'waiting_me')
            ->update(['status' => 'brief_received']);

        DB::table('opportunities')
            ->where('status', 'resume_sent')
            ->update(['status' => 'contacted']);

        DB::table('opportunities')
            ->where('status', 'waiting_them')
            ->update(['status' => 'no_response']);
    }
};
