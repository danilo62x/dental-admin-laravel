<?php

namespace Database\Factories;

use App\Models\Procedure;
use App\Models\Treatment;
use App\Models\TreatmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TreatmentItem>
 */
class TreatmentItemFactory extends Factory
{
    protected $model = TreatmentItem::class;

    public function definition(): array
    {
        $procedure = Procedure::inRandomOrder()->first();

        return [
            'treatment_id' => Treatment::factory(),
            'procedure_id' => $procedure?->id,
            'description'  => $procedure?->name ?? $this->faker->sentence(3),
            'quantity'     => $this->faker->numberBetween(1, 4),
            'unit_price'   => $procedure?->price ?? $this->faker->randomFloat(2, 80, 1500),
        ];
    }
}
