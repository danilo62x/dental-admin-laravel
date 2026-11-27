<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        $name = $this->faker->name();

        return [
            'name'            => $name,
            'email'           => $this->faker->unique()->safeEmail(),
            'phone'           => $this->faker->phoneNumber(),
            'cpf'             => $this->faker->numerify('###.###.###-##'),
            'birth_date'      => $this->faker->dateTimeBetween('-70 years', '-5 years')->format('Y-m-d'),
            'gender'          => $this->faker->randomElement(['male', 'female', 'not_informed']),
            'avatar'          => 'https://ui-avatars.com/api/?background=0d9488&color=fff&name=' . urlencode($name),
            'address'         => $this->faker->streetAddress(),
            'city'            => $this->faker->city(),
            'medical_history' => $this->faker->optional(0.4)->sentence(),
            'notes'           => $this->faker->optional(0.3)->sentence(),
            'status'          => $this->faker->randomElement(['active', 'active', 'active', 'inactive']),
        ];
    }
}
