<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestAppointmentsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Próximas consultas';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Appointment::query()
                    ->whereIn('status', ['scheduled', 'confirmed'])
                    ->whereDate('scheduled_at', '>=', today())
                    ->orderBy('scheduled_at')
                    ->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Data/Hora')
                    ->dateTime('d/m/Y H:i'),
                Tables\Columns\TextColumn::make('patient.name')
                    ->label('Paciente')
                    ->default('—'),
                Tables\Columns\TextColumn::make('dentist.name')
                    ->label('Dentista')
                    ->default('—'),
                Tables\Columns\TextColumn::make('procedure.name')
                    ->label('Procedimento')
                    ->default('—'),
                Tables\Columns\TextColumn::make('price')
                    ->label('Valor')
                    ->money('BRL')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'scheduled' => 'info',
                        'confirmed' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'no_show'   => 'warning',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'scheduled' => 'Agendada',
                        'confirmed' => 'Confirmada',
                        'completed' => 'Realizada',
                        'cancelled' => 'Cancelada',
                        'no_show'   => 'Não compareceu',
                        default     => $state,
                    }),
            ])
            ->paginated(false);
    }
}
