<?php

namespace Database\Factories;

use App\Models\ConsentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsentRecord>
 */
class ConsentRecordFactory extends Factory
{
    /**
     * Default state: complete consent, so the photographs it covers may be published.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => ucfirst(fake()->words(3, true)).' screening',
            'consent_obtained' => true,
            'given_by' => fake()->name().' (Head teacher)',
            'consent_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'form_reference' => fake()->unique()->bothify('CF-2026-###'),
            'form_file_path' => null,
            'notes' => null,
            'recorded_by' => null,
        ];
    }

    public function incomplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'given_by' => null,
            'form_reference' => null,
        ]);
    }

    public function notObtained(): static
    {
        return $this->state(fn (array $attributes) => ['consent_obtained' => false]);
    }
}
