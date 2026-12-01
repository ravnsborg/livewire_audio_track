<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientLocation>
 */
class ClientLocationFactory extends Factory
{
    private const LOCATIONS = [
        [
            'title' => 'Trevi Fountain',
            'address' => 'Piazza di Trevi, 00187 Roma RM, Italy',
        ],
        [
            'title' => 'Colosseum',
            'address' => 'Piazza del Colosseo, 1, 00184 Roma RM, Italy',
        ],
        [
            'title' => 'Piazza Navona',
            'address' => 'Piazza Navona, 00186 Roma RM, Italy',
        ],
        [
            'title' => 'Pantheon',
            'address' => 'Piazza della Rotonda, 00186 Roma RM, Italy',
        ],
        [
            'title' => 'Roman Forum',
            'address' => 'Via della Salara Vecchia, 5/6, 00186 Roma RM, Italy',
        ],
        [
            'title' => 'Vatican Museums',
            'address' => 'Viale Vaticano, 00165 Roma RM, Italy',
        ],
        [
            'title' => "St. Peter's Basilica",
            'address' => 'Piazza San Pietro, 00120 Città del Vaticano',
        ],
        [
            'title' => 'Spanish Steps',
            'address' => 'Piazza di Spagna, 00187 Roma RM, Italy',
        ],
        [
            'title' => "Castel Sant'Angelo",
            'address' => 'Lungotevere Castello, 50, 00193 Roma RM, Italy',
        ],
        [
            'title' => "Campo de' Fiori",
            'address' => "Piazza Campo de' Fiori, 00186 Roma RM, Italy",
        ],
        [
            'title' => 'Piazza del Popolo',
            'address' => 'Piazza del Popolo, 00187 Roma RM, Italy',
        ],
        [
            'title' => 'Borghese Gallery',
            'address' => 'Piazzale Scipione Borghese, 5, 00197 Roma RM, Italy',
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $location = fake()->randomElement(self::LOCATIONS);

        return [
            'client_id' => Client::factory(),
            'title' => $location['title'],
            'address' => $location['address'],
        ];
    }
}
