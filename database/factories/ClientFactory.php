<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    private const CLIENT_NAMES = [
        'Little Italy Tours',
        'Rome Adventures',
        'Eternal City Excursions',
        'Roma Discovery Tours',
        'Vatican Visit Tours',
        'Roman Holiday Travel',
        'The Rome Experience',
        'Gladiator City Tours',
        'Bella Roma Travel',
        'Ancient Rome Journeys',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(self::CLIENT_NAMES),
            'primary_contact_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->companyEmail(),
            'address' => fake()->address(),
        ];
    }
}
