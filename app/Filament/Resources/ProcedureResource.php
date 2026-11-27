<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProcedureResource\Pages;
use App\Models\Procedure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProcedureResource extends Resource
{
    protected static ?string $model = Procedure::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Procedimentos';
    protected static ?string $modelLabel = 'Procedimento';
    protected static ?string $pluralModelLabel = 'Procedimentos';
    protected static ?int $navigationSort = 1;

    protected const CATEGORIES = [
        'Preventivo'              => 'Preventivo',
        'Restaurador'             => 'Restaurador',
        'Cirúrgico'               => 'Cirúrgico',
        'Endodontia'              => 'Endodontia',
        'Estético'                => 'Estético',
        'Ortodontia'              => 'Ortodontia',
        'Implante'                => 'Implante',
        'Prótese'                 => 'Prótese',
        'Periodontia'             => 'Periodontia',
        'Diagnóstico'             => 'Diagnóstico',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'category'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Categoria' => $record->category ?: '—',
            'Duração'   => $record->duration_minutes . ' min',
            'Preço'     => 'R$ ' . number_format((float) $record->price, 2, ',', '.'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('is_active', true)->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Informações do procedimento')
                            ->description('Nome, categoria e descrição clínica.')
                            ->icon('heroicon-o-beaker')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Select::make('category')
                                        ->label('Categoria')
                                        ->options(self::CATEGORIES)
                                        ->searchable()
                                        ->native(false),
                                    Forms\Components\TextInput::make('duration_minutes')
                                        ->label('Duração (minutos)')
                                        ->numeric()
                                        ->default(30)
                                        ->minValue(5)
                                        ->suffix('min'),
                                ]),
                                Forms\Components\Textarea::make('description')
                                    ->label('Descrição clínica')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Valor & disponibilidade')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Valor')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->minValue(0),
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Procedimento ativo')
                                    ->default(true)
                                    ->helperText('Apenas procedimentos ativos aparecem no agendamento.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Procedimento')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Duração')
                    ->suffix(' min')
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Ativo'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Categoria')
                    ->options(self::CATEGORIES)
                    ->multiple(),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativo'),
                Tables\Filters\Filter::make('price')
                    ->form([
                        Forms\Components\TextInput::make('price_from')->label('Valor de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('price_to')->label('Valor até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['price_from'], fn (Builder $q, $v): Builder => $q->where('price', '>=', $v))
                            ->when($data['price_to'], fn (Builder $q, $v): Builder => $q->where('price', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['price_from'] ?? null) {
                            $indicators[] = 'A partir de R$ ' . $data['price_from'];
                        }
                        if ($data['price_to'] ?? null) {
                            $indicators[] = 'Até R$ ' . $data['price_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->beforeReplicaSaved(function (Procedure $replica): void {
                            $replica->name = $replica->name . ' (cópia)';
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Procedimentos ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('gray')
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Procedimento')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('description')->label('Descrição clínica')->placeholder('—'),
                        ]),
                    Infolists\Components\Section::make('Detalhes')
                        ->schema([
                            Infolists\Components\TextEntry::make('category')->label('Categoria')->badge()->color('primary')->placeholder('—'),
                            Infolists\Components\TextEntry::make('duration_minutes')->label('Duração')->suffix(' min'),
                            Infolists\Components\TextEntry::make('price')->label('Valor')->money('BRL')->weight('bold')->color('success'),
                            Infolists\Components\IconEntry::make('is_active')->label('Ativo')->boolean(),
                        ])
                        ->grow(false),
                ])->from('md'),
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
            'index'  => Pages\ListProcedures::route('/'),
            'create' => Pages\CreateProcedure::route('/create'),
            'view'   => Pages\ViewProcedure::route('/{record}'),
            'edit'   => Pages\EditProcedure::route('/{record}/edit'),
        ];
    }
}
