<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PreviewSystemSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CategorySeeder::class,
            PreviewPurgeSeeder::class,
            PreviewDataSeeder::class,
        ]);
    }
}
