<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TreatmentResource\Pages;
use App\Filament\Resources\TreatmentResource\RelationManagers;
use App\Models\Procedure;
use App\Models\Treatment;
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

class TreatmentResource extends Resource
{
    protected static ?string $model = Treatment::class;
    protected static ?string $recordTitleAttribute = 'title';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Clínica';
    protected static ?string $navigationLabel = 'Tratamentos';
    protected static ?string $modelLabel = 'Tratamento';
    protected static ?string $pluralModelLabel = 'Tratamentos';
    protected static ?int $navigationSort = 4;

    protected const STATUSES = [
        'planning'  => 'Planejamento',
        'active'    => 'Em andamento',
        'completed' => 'Concluído',
        'cancelled' => 'Cancelado',
    ];

    protected const STATUS_COLORS = [
        'planning'  => 'info',
        'active'    => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'patient.name', 'dentist.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Paciente' => $record->patient?->name ?? '—',
            'Dentista' => $record->dentist?->name ?? '—',
            'Total'    => 'R$ ' . number_format((float) $record->total, 2, ',', '.'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'active')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados do plano')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Título do plano')
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),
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
                            ->label('Dentista responsável')
                            ->relationship('dentist', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('planning')
                            ->native(false)
                            ->required(),
                    ]),

                Forms\Components\Section::make('Procedimentos do plano')
                    ->icon('heroicon-o-list-bullet')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->label('')
                            ->schema([
                                Forms\Components\Select::make('procedure_id')
                                    ->label('Procedimento')
                                    ->relationship('procedure', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set): void {
                                        $procedure = Procedure::find($state);
                                        if ($procedure) {
                                            $set('description', $procedure->name);
                                            $set('unit_price', $procedure->price);
                                        }
                                    })
                                    ->columnSpan(4),
                                Forms\Components\TextInput::make('description')
                                    ->label('Descrição')
                                    ->required()
                                    ->columnSpan(4),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Qtd')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Valor un.')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(0)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                            ])
                            ->columns(12)
                            ->live()
                            ->defaultItems(1)
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => $state['description'] ?? 'Novo procedimento')
                            ->addActionLabel('Adicionar procedimento'),

                        Forms\Components\Placeholder::make('total_preview')
                            ->label('Total do plano')
                            ->content(function (Get $get): string {
                                $total = collect($get('items') ?? [])
                                    ->sum(fn ($i): float => (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0));
                                return 'R$ ' . number_format($total, 2, ',', '.');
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
                Tables\Columns\TextColumn::make('title')
                    ->label('Plano de tratamento')
                    ->searchable()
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
                    ->default('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('items_count')
                    ->label('Procedimentos')
                    ->counts('items')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Criado de'),
                        Forms\Components\DatePicker::make('until')->label('Criado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Iniciar')
                    ->icon('heroicon-o-play')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (Treatment $record): bool => $record->status === 'planning')
                    ->action(function (Treatment $record): void {
                        $record->update(['status' => 'active']);
                        Notification::make()->title('Tratamento iniciado')->success()->send();
                    }),
                Tables\Actions\Action::make('complete')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Treatment $record): bool => $record->status === 'active')
                    ->action(function (Treatment $record): void {
                        $record->update(['status' => 'completed']);
                        Notification::make()->title('Tratamento concluído')->success()->send();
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
                    Tables\Actions\BulkAction::make('complete')
                        ->label('Concluir selecionados')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'completed']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Plano')
                        ->schema([
                            Infolists\Components\TextEntry::make('title')->label('Título')->weight('bold'),
                            Infolists\Components\TextEntry::make('patient.name')->label('Paciente')->placeholder('—'),
                            Infolists\Components\TextEntry::make('dentist.name')->label('Dentista responsável')->placeholder('—'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Financeiro')
                        ->schema([
                            Infolists\Components\TextEntry::make('total')
                                ->label('Total')
                                ->money('BRL')
                                ->size('lg')
                                ->weight('bold')
                                ->color('success'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Procedimentos')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('description')->label('Procedimento')->columnSpan(2),
                                Infolists\Components\TextEntry::make('quantity')->label('Qtd'),
                                Infolists\Components\TextEntry::make('unit_price')->label('Valor un.')->money('BRL'),
                                Infolists\Components\TextEntry::make('total')
                                    ->label('Total')
                                    ->money('BRL')
                                    ->state(fn ($record): float => $record->quantity * (float) $record->unit_price),
                            ])
                            ->columns(5),
                    ]),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TreatmentItemsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListTreatments::route('/'),
            'create' => Pages\CreateTreatment::route('/create'),
            'view'   => Pages\ViewTreatment::route('/{record}'),
            'edit'   => Pages\EditTreatment::route('/{record}/edit'),
        ];
    }
}
