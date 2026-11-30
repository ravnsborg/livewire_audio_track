<?php

namespace Database\Factories;

use App\Models\Dispatch;
use App\Models\DispatchStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DispatchStatusHistory>
 */
class DispatchStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dispatch_id' => Dispatch::factory(),
            'previous_status' => 'staged',
            'new_status' => 'in_transit',
            'changed_by_user_id' => User::factory(),
            'changed_at' => now(),
        ];
    }
}
