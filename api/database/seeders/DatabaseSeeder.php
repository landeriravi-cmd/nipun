<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (config('app.seed_dev_users')) {
            $this->call(LocalDevAuthSeeder::class);
        }
    }
}
