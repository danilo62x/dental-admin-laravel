<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AppointmentResource\Pages;
use App\Models\Appointment;
use App\Models\Procedure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;
    protected static ?string $recordTitleAttribute = 'scheduled_at';
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Clínica';
    protected static ?string $navigationLabel = 'Consultas';
    protected static ?string $modelLabel = 'Consulta';
    protected static ?string $pluralModelLabel = 'Consultas';
    protected static ?int $navigationSort = 3;

    protected const STATUSES = [
        'scheduled' => 'Agendada',
        'confirmed' => 'Confirmada',
        'completed' => 'Realizada',
        'cancelled' => 'Cancelada',
        'no_show'   => 'Não compareceu',
    ];

    protected const STATUS_COLORS = [
        'scheduled' => 'info',
        'confirmed' => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger',
        'no_show'   => 'warning',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['patient.name', 'dentist.name', 'procedure.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Paciente' => $record->patient?->name ?? '—',
            'Dentista' => $record->dentist?->name ?? '—',
            'Data'     => $record->scheduled_at?->format('d/m/Y H:i') ?? '—',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::whereIn('status', ['scheduled', 'confirmed'])
            ->whereDate('scheduled_at', today())
            ->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da consulta')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('patient_id')
                            ->label('Paciente')
                            ->relationship('patient', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                Forms\Components\TextInput::make('phone')->label('Telefone')->tel(),
                            ])
                            ->required(),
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
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $procedure = Procedure::find($state);
                                if ($procedure) {
                                    $set('price', $procedure->price);
                                    $set('duration_minutes', $procedure->duration_minutes);
                                }
                            }),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('scheduled')
                            ->native(false)
                            ->required(),
                        Forms\Components\DateTimePicker::make('scheduled_at')
                            ->label('Data e hora')
                            ->displayFormat('d/m/Y H:i')
                            ->default(now()->addDay()->setTime(9, 0))
                            ->required(),
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label('Duração (min)')
                            ->numeric()
                            ->default(30)
                            ->suffix('min'),
                        Forms\Components\TextInput::make('price')
                            ->label('Valor cobrado')
                            ->numeric()
                            ->prefix('R$'),
                        Forms\Components\Placeholder::make('total_info')
                            ->label('Valor formatado')
                            ->content(function (Get $get): string {
                                $price = (float) ($get('price') ?? 0);
                                return $price > 0
                                    ? 'R$ ' . number_format($price, 2, ',', '.')
                                    : 'Sem valor definido';
                            }),
                    ]),
                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas clínicas')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Data')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('patient.name')
                    ->label('Paciente')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('dentist.name')
                    ->label('Dentista')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('procedure.name')
                    ->label('Procedimento')
                    ->searchable()
                    ->default('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Duração')
                    ->suffix(' min')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('dentist')
                    ->label('Dentista')
                    ->relationship('dentist', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('procedure')
                    ->label('Procedimento')
                    ->relationship('procedure', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('scheduled_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('De'),
                        Forms\Components\DatePicker::make('until')->label('Até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('scheduled_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('scheduled_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('confirm')
                    ->label('Confirmar')
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (Appointment $record): bool => $record->status === 'scheduled')
                    ->action(function (Appointment $record): void {
                        $record->update(['status' => 'confirmed']);
                        Notification::make()->title('Consulta confirmada')->success()->send();
                    }),
                Tables\Actions\Action::make('complete')
                    ->label('Realizar')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Appointment $record): bool => $record->status === 'confirmed')
                    ->action(function (Appointment $record): void {
                        $record->update(['status' => 'completed']);
                        Notification::make()->title('Consulta marcada como realizada')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('confirm')
                        ->label('Confirmar selecionadas')
                        ->icon('heroicon-o-check-circle')
                        ->color('primary')
                        ->action(fn ($records) => $records->each->update(['status' => 'confirmed']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('cancel')
                        ->label('Cancelar selecionadas')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'cancelled']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Consulta')
                        ->schema([
                            Infolists\Components\TextEntry::make('patient.name')->label('Paciente')->weight('bold'),
                            Infolists\Components\TextEntry::make('dentist.name')->label('Dentista')->placeholder('—'),
                            Infolists\Components\TextEntry::make('procedure.name')->label('Procedimento')->placeholder('—'),
                            Infolists\Components\TextEntry::make('scheduled_at')->label('Data e hora')->dateTime('d/m/Y H:i'),
                            Infolists\Components\TextEntry::make('duration_minutes')->label('Duração')->suffix(' minutos'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Financeiro')
                        ->schema([
                            Infolists\Components\TextEntry::make('price')
                                ->label('Valor')
                                ->money('BRL')
                                ->size('lg')
                                ->weight('bold')
                                ->color('success')
                                ->placeholder('—'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Notas clínicas')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem notas.'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListAppointments::route('/'),
            'create' => Pages\CreateAppointment::route('/create'),
            'view'   => Pages\ViewAppointment::route('/{record}'),
            'edit'   => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }
}
