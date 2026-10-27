<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The legacy schema was imported from a MySQL dump that created MyISAM
     * tables. MyISAM does not enforce foreign keys, transactions or cascades,
     * which the member module (and the rest of the Laravel app) relies on.
     *
     * Convert every imported table to InnoDB so the member tables can declare
     * proper constraints on `users`. This is idempotent — tables already on
     * InnoDB are skipped.
     */
    public function up(): void
    {
        $database = DB::getDatabaseName();

        $tables = DB::select(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND ENGINE = ?',
            [$database, 'MyISAM']
        );

        foreach ($tables as $table) {
            DB::statement('ALTER TABLE `'.str_replace('`', '``', $table->TABLE_NAME).'` ENGINE=InnoDB');
        }
    }

    public function down(): void
    {
        // Engine conversion is one-way; there is nothing sensible to revert to.
    }
};
