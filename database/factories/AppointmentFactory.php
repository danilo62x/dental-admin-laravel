<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Procedure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $procedure = Procedure::inRandomOrder()->first();

        return [
            'patient_id'       => Patient::factory(),
            'dentist_id'       => Dentist::factory(),
            'procedure_id'     => $procedure?->id,
            'scheduled_at'     => $this->faker->dateTimeBetween('-3 months', '+2 months'),
            'duration_minutes' => $procedure?->duration_minutes ?? $this->faker->randomElement([30, 45, 60, 90]),
            'status'           => $this->faker->randomElement(['scheduled', 'scheduled', 'confirmed', 'completed', 'completed', 'cancelled', 'no_show']),
            'price'            => $procedure?->price ?? $this->faker->randomFloat(2, 80, 1500),
            'notes'            => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
