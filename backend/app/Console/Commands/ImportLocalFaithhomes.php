<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLocalFaithhomes extends Command
{
    protected $signature = 'import:local-faithhomes';
    protected $description = 'Import local_fhs SQL dump into local_faithhomes table';

    public function handle()
    {
        $sqlFile = database_path('sql/local_fhs.sql');

        if (!file_exists($sqlFile)) {
            $this->error("SQL file not found: $sqlFile");
            return;
        }

        DB::unprepared(file_get_contents($sqlFile));

        $this->info("Local Faithhomes imported successfully.");
    }
}
