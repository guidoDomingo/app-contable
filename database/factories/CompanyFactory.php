<?php

namespace Database\Factories;

use App\Models\AccountingFirm;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'accounting_firm_id' => AccountingFirm::factory(),
            'legal_name' => fake()->company(),
            'ruc' => fake()->unique()->numerify('#######'),
            'dv' => fake()->numerify('#'),
            'status' => 'active',
            'timezone' => 'America/Asuncion',
            'base_currency' => 'PYG',
            'created_by' => User::factory(),
        ];
    }
}
