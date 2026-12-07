<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('meet_our_tutors')) {
            return;
        }

        DB::table('meet_our_tutors')
            ->where('name', 'Ashkar M M')
            ->where('designation', 'Fide Raing')
            ->update(['designation' => 'Fide Rating']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('meet_our_tutors')) {
            return;
        }

        DB::table('meet_our_tutors')
            ->where('name', 'Ashkar M M')
            ->where('designation', 'Fide Rating')
            ->update(['designation' => 'Fide Raing']);
    }
};
