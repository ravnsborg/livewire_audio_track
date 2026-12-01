<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientLocation;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<ClientLocation>
 */
class ClientLocationFactory extends Factory
{
    private const LOCATIONS = [
        'Trevi Fountain' => 'Piazza di Trevi, 00187 Roma RM, Italy',
        'Colosseum' => 'Piazza del Colosseo, 1, 00184 Roma RM, Italy',
        'Piazza Navona' => 'Piazza Navona, 00186 Roma RM, Italy',
        'Pantheon' => 'Piazza della Rotonda, 00186 Roma RM, Italy',
        'Roman Forum' => 'Via della Salara Vecchia, 5/6, 00186 Roma RM, Italy',
        'Vatican Museums' => 'Viale Vaticano, 00165 Roma RM, Italy',
        "St. Peter's Basilica" => 'Piazza San Pietro, 00120 Città del Vaticano',
        'Spanish Steps' => 'Piazza di Spagna, 00187 Roma RM, Italy',
        "Castel Sant'Angelo" => 'Lungotevere Castello, 50, 00193 Roma RM, Italy',
        "Campo de' Fiori" => "Piazza Campo de' Fiori, 00186 Roma RM, Italy",
        'Piazza del Popolo' => 'Piazza del Popolo, 00187 Roma RM, Italy',
        'Borghese Gallery' => 'Piazzale Scipione Borghese, 5, 00197 Roma RM, Italy',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'title' => fn (array $attributes): string => $this->uniqueTitleForClient($attributes['client_id']),
            'address' => fn (array $attributes): string => self::LOCATIONS[$attributes['title']] ?? fake()->address(),
        ];
    }

    private function uniqueTitleForClient(int $clientId): string
    {
        $existingTitles = ClientLocation::query()
            ->where('client_id', $clientId)
            ->pluck('title')
            ->all();

        $availableTitles = array_values(array_diff(array_keys(self::LOCATIONS), $existingTitles));

        if ($availableTitles === []) {
            throw new LogicException("Client {$clientId} has no unused landmark titles available.");
        }

        $scopedTitles = array_map(
            static fn (string $title): string => "{$clientId}|{$title}",
            $availableTitles,
        );
        $scopedTitle = fake()->unique()->randomElement($scopedTitles);

        return substr($scopedTitle, strlen((string) $clientId) + 1);
    }
}
