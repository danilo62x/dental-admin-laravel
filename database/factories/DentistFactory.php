<?php

namespace Database\Factories;

use App\Models\Dentist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Dentist>
 */
class DentistFactory extends Factory
{
    protected $model = Dentist::class;

    protected array $specialties = [
        'Clínico Geral',
        'Ortodontia',
        'Endodontia',
        'Periodontia',
        'Implantodontia',
        'Odontopediatria',
        'Cirurgia Bucomaxilofacial',
        'Estética Dental',
        'Prótese Dentária',
    ];

    public function definition(): array
    {
        $name      = 'Dr(a). ' . $this->faker->name();
        $specialty = $this->faker->randomElement($this->specialties);

        return [
            'name'       => $name,
            'email'      => $this->faker->unique()->safeEmail(),
            'phone'      => $this->faker->phoneNumber(),
            'cro_number' => 'CRO-' . strtoupper($this->faker->stateAbbr()) . ' ' . $this->faker->numerify('#####'),
            'specialty'  => $specialty,
            'avatar'     => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($name),
            'bio'        => $this->faker->optional(0.6)->sentence(12),
            'is_active'  => $this->faker->boolean(85),
        ];
    }
}
