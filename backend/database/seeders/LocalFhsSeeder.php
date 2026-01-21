<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocalFhsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('sql/local_fhs.sql');

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::unprepared(file_get_contents($path));
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
}
