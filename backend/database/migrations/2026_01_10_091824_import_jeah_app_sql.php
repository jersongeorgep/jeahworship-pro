<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        $sqlPath = database_path('sql/jeahold.sql');

        if (!File::exists($sqlPath)) {
            throw new RuntimeException('SQL file not found: ' . $sqlPath);
        }

        DB::unprepared(File::get($sqlPath));
    }

    public function down(): void
    {
        // OPTIONAL:
        // Drop tables manually if rollback is required
        // Example:
        // Schema::dropIfExists('table_name');
    }
};
