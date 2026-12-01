<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    private const DRIVER_NAME = 'Joe Driver';

    private const EMAIL = 'joedriver@audiotrack.com';

    private const PASSWORD = 'admin';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => self::DRIVER_NAME,
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        Driver::factory()
            ->for($user)
            ->create(['status' => 'active']);
    }
}
