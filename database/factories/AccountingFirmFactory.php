<?php

namespace Database\Factories;

use App\Models\AccountingFirm;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountingFirm>
 */
class AccountingFirmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'legal_name' => fake()->company(),
            'status' => 'active',
            'timezone' => 'America/Asuncion',
            'currency_code' => 'PYG',
            'created_by' => User::factory(),
        ];
    }
}
