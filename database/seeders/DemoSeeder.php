<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Procedure;
use App\Models\Treatment;
use App\Models\TreatmentItem;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Procedimentos (catálogo da clínica)
        $procedures = Procedure::factory()->count(18)->create();

        // 2. Dentistas
        $dentists = Dentist::factory()->count(6)->create();

        // 3. Pacientes
        $patients = Patient::factory()->count(30)->create();

        // 4. Consultas
        Appointment::factory()
            ->count(80)
            ->recycle($patients)
            ->recycle($dentists)
            ->create()
            ->each(function (Appointment $appointment) use ($procedures): void {
                $procedure = $procedures->random();
                $appointment->procedure_id = $procedure->id;
                $appointment->price        = $procedure->price;
                $appointment->saveQuietly();
            });

        // 5. Planos de tratamento
        Treatment::factory()
            ->count(25)
            ->recycle($patients)
            ->recycle($dentists)
            ->create()
            ->each(function (Treatment $treatment) use ($procedures): void {
                $selectedProcedures = $procedures->random(rand(2, 5));

                foreach ($selectedProcedures as $procedure) {
                    TreatmentItem::factory()->create([
                        'treatment_id' => $treatment->id,
                        'procedure_id' => $procedure->id,
                        'description'  => $procedure->name,
                        'quantity'     => rand(1, 3),
                        'unit_price'   => $procedure->price,
                    ]);
                }

                $treatment->recalculateTotal();
            });
    }
}
