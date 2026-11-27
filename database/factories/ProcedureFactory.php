<?php

namespace Database\Factories;

use App\Models\Procedure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Procedure>
 */
class ProcedureFactory extends Factory
{
    protected $model = Procedure::class;

    protected array $procedures = [
        ['name' => 'Limpeza e Profilaxia',        'category' => 'Preventivo',    'duration' => 45,  'price' => 150.00],
        ['name' => 'Restauração com Resina',       'category' => 'Restaurador',   'duration' => 60,  'price' => 280.00],
        ['name' => 'Extração Simples',             'category' => 'Cirúrgico',     'duration' => 30,  'price' => 200.00],
        ['name' => 'Extração de Siso',             'category' => 'Cirúrgico',     'duration' => 90,  'price' => 550.00],
        ['name' => 'Canal (Endodontia)',           'category' => 'Endodontia',    'duration' => 90,  'price' => 800.00],
        ['name' => 'Clareamento a Laser',          'category' => 'Estético',      'duration' => 120, 'price' => 1200.00],
        ['name' => 'Clareamento Caseiro',          'category' => 'Estético',      'duration' => 30,  'price' => 650.00],
        ['name' => 'Aparelho Ortodôntico Metálico','category' => 'Ortodontia',    'duration' => 60,  'price' => 3500.00],
        ['name' => 'Aparelho Transparente (Aligner)','category' => 'Ortodontia',  'duration' => 60,  'price' => 5500.00],
        ['name' => 'Implante Dentário',            'category' => 'Implante',      'duration' => 120, 'price' => 4500.00],
        ['name' => 'Coroa de Porcelana',           'category' => 'Prótese',       'duration' => 90,  'price' => 2200.00],
        ['name' => 'Faceta de Porcelana',          'category' => 'Estético',      'duration' => 90,  'price' => 1800.00],
        ['name' => 'Consulta de Avaliação',        'category' => 'Preventivo',    'duration' => 30,  'price' => 100.00],
        ['name' => 'Tratamento de Gengiva',        'category' => 'Periodontia',   'duration' => 60,  'price' => 350.00],
        ['name' => 'Raspagem Subgengival',         'category' => 'Periodontia',   'duration' => 90,  'price' => 480.00],
        ['name' => 'Prótese Total (Dentadura)',    'category' => 'Prótese',       'duration' => 60,  'price' => 1500.00],
        ['name' => 'Radiografia Panorâmica',       'category' => 'Diagnóstico',   'duration' => 15,  'price' => 120.00],
        ['name' => 'Consulta de Retorno',          'category' => 'Preventivo',    'duration' => 20,  'price' => 80.00],
    ];

    public function definition(): array
    {
        $proc = $this->faker->randomElement($this->procedures);
        $price = $proc['price'] * $this->faker->randomFloat(2, 0.9, 1.1);

        return [
            'name'             => $proc['name'],
            'category'         => $proc['category'],
            'description'      => $this->faker->optional(0.6)->sentence(10),
            'duration_minutes' => $proc['duration'],
            'price'            => round($price, 2),
            'is_active'        => $this->faker->boolean(90),
        ];
    }
}
