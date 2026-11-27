<?php

namespace App\Filament\Resources\PatientResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TreatmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'treatments';
    protected static ?string $title = 'Planos de Tratamento';
    protected static ?string $recordTitleAttribute = 'title';
    protected static ?string $icon = 'heroicon-o-clipboard-document-check';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Título do plano')
                ->required()
                ->maxLength(200),
            Forms\Components\Select::make('dentist_id')
                ->label('Dentista responsável')
                ->relationship('dentist', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'planning'  => 'Planejamento',
                    'active'    => 'Em andamento',
                    'completed' => 'Concluído',
                    'cancelled' => 'Cancelado',
                ])
                ->default('planning')
                ->native(false)
                ->required(),
            Forms\Components\TextInput::make('total')
                ->label('Total (R$)')
                ->numeric()
                ->prefix('R$')
                ->default(0),
            Forms\Components\Textarea::make('notes')
                ->label('Observações')
                ->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Plano')
                    ->searchable(),
                Tables\Columns\TextColumn::make('dentist.name')
                    ->label('Dentista')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'planning'  => 'info',
                        'active'    => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planning'  => 'Planejamento',
                        'active'    => 'Em andamento',
                        'completed' => 'Concluído',
                        'cancelled' => 'Cancelado',
                        default     => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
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
            ->emptyStateHeading('Nenhum plano de tratamento')
            ->emptyStateDescription('Este paciente ainda não tem planos de tratamento.');
    }
}
