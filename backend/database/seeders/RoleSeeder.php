<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'supplier', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'volunteer', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'api']); 
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
    }
}
