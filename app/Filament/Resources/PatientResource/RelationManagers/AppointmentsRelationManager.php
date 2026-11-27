<?php

namespace App\Filament\Resources\PatientResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';
    protected static ?string $title = 'Consultas';
    protected static ?string $recordTitleAttribute = 'scheduled_at';
    protected static ?string $icon = 'heroicon-o-calendar-days';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('dentist_id')
                ->label('Dentista')
                ->relationship('dentist', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('procedure_id')
                ->label('Procedimento')
                ->relationship('procedure', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\DateTimePicker::make('scheduled_at')
                ->label('Data e hora')
                ->displayFormat('d/m/Y H:i')
                ->required()
                ->default(now()),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'scheduled'  => 'Agendada',
                    'confirmed'  => 'Confirmada',
                    'completed'  => 'Realizada',
                    'cancelled'  => 'Cancelada',
                    'no_show'    => 'Não compareceu',
                ])
                ->default('scheduled')
                ->native(false)
                ->required(),
            Forms\Components\TextInput::make('price')
                ->label('Valor')
                ->numeric()
                ->prefix('R$'),
            Forms\Components\Textarea::make('notes')
                ->label('Observações')
                ->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('scheduled_at')
            ->columns([
                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Data')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('dentist.name')
                    ->label('Dentista'),
                Tables\Columns\TextColumn::make('procedure.name')
                    ->label('Procedimento')
                    ->placeholder('—'),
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
            ->defaultSort('scheduled_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Nenhuma consulta')
            ->emptyStateDescription('Este paciente ainda não tem consultas agendadas.');
    }
}
