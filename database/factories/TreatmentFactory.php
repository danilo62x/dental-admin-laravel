<?php

namespace Database\Factories;

use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Treatment>
 */
class TreatmentFactory extends Factory
{
    protected $model = Treatment::class;

    protected array $titles = [
        'Tratamento Ortodôntico Completo',
        'Reabilitação Oral Total',
        'Clareamento + Facetas Estéticas',
        'Implante com Coroa Unitária',
        'Tratamento Periodontal',
        'Endodontia + Restauração',
        'Prótese Parcial Removível',
        'Cirurgia de Siso + Recuperação',
        'Plano Preventivo Anual',
        'Reconstrução com Resina Composta',
    ];

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'dentist_id' => Dentist::factory(),
            'title'      => $this->faker->randomElement($this->titles),
            'status'     => $this->faker->randomElement(['planning', 'active', 'active', 'completed', 'cancelled']),
            'total'      => 0,
            'notes'      => $this->faker->optional(0.4)->sentence(10),
        ];
    }
}
