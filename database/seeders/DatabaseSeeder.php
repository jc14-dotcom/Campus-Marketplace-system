<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(CategorySeeder::class);

        $seedUserPassword = env('SEED_USER_PASSWORD') ?: Str::random(24);

        $user = User::query()->firstOrCreate([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ], [
            'password' => Hash::make($seedUserPassword),
        ]);

        if (! $user->hasRole('Student')) {
            $user->assignRole('Student');
        }

        $this->call(ProductSeeder::class);
    }
}
