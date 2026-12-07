<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SLUG = 'archer-chess-academy-opening-guide-2026';

    public function up(): void
    {
        if (! Schema::hasTable('blogs')) {
            return;
        }

        DB::table('blogs')
            ->where('slug', self::SLUG)
            ->where('title', 'like', 'rcher Chess Academy%')
            ->update(['title' => DB::raw("CONCAT('A', title)")]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('blogs')) {
            return;
        }

        DB::table('blogs')
            ->where('slug', self::SLUG)
            ->where('title', 'like', 'Archer Chess Academy%')
            ->update(['title' => DB::raw('SUBSTRING(title, 2)')]);
    }
};
