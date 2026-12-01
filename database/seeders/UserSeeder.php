<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    private const EMAIL = 'admin@audiotrack.com';

    private const PASSWORD = 'admin';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::query()->firstOrNew([
            'email' => self::EMAIL,
        ]);

        $user->forceFill([
            'name' => 'Local Admin',
            'password' => self::PASSWORD,
            'email_verified_at' => now(),
        ])->save();
    }
}
