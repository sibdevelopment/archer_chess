<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_SLUG = 'rcher-chess-academy-opening-guide-2026';

    private const NEW_SLUG = 'archer-chess-academy-opening-guide-2026';

    public function up(): void
    {
        if (! Schema::hasTable('blogs')) {
            return;
        }

        DB::table('blogs')
            ->where('slug', self::OLD_SLUG)
            ->update(['slug' => self::NEW_SLUG]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('blogs')) {
            return;
        }

        DB::table('blogs')
            ->where('slug', self::NEW_SLUG)
            ->update(['slug' => self::OLD_SLUG]);
    }
};
