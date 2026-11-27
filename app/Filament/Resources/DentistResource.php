<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DentistResource\Pages;
use App\Models\Dentist;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DentistResource extends Resource
{
    protected static ?string $model = Dentist::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'Clínica';
    protected static ?string $navigationLabel = 'Dentistas';
    protected static ?string $modelLabel = 'Dentista';
    protected static ?string $pluralModelLabel = 'Dentistas';
    protected static ?int $navigationSort = 2;

    protected const SPECIALTIES = [
        'Clínico Geral'                  => 'Clínico Geral',
        'Ortodontia'                     => 'Ortodontia',
        'Endodontia'                     => 'Endodontia',
        'Periodontia'                    => 'Periodontia',
        'Implantodontia'                 => 'Implantodontia',
        'Odontopediatria'                => 'Odontopediatria',
        'Cirurgia Bucomaxilofacial'      => 'Cirurgia Bucomaxilofacial',
        'Estética Dental'                => 'Estética Dental',
        'Prótese Dentária'               => 'Prótese Dentária',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'cro_number', 'specialty'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Especialidade' => $record->specialty ?: '—',
            'CRO'           => $record->cro_number ?: '—',
            'Email'         => $record->email ?: '—',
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
                        Forms\Components\Section::make('Dados do dentista')
                            ->description('Informações profissionais e de contato.')
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Forms\Components\FileUpload::make('avatar')
                                    ->label('Foto')
                                    ->avatar()
                                    ->image()
                                    ->imageEditor()
                                    ->directory('avatars')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome completo')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('email')
                                        ->label('Email')
                                        ->email()
                                        ->unique(ignoreRecord: true)
                                        ->prefixIcon('heroicon-o-envelope'),
                                    Forms\Components\TextInput::make('phone')
                                        ->label('Telefone')
                                        ->tel()
                                        ->maxLength(30)
                                        ->prefixIcon('heroicon-o-phone'),
                                    Forms\Components\TextInput::make('cro_number')
                                        ->label('CRO')
                                        ->maxLength(30)
                                        ->prefixIcon('heroicon-o-identification'),
                                    Forms\Components\Select::make('specialty')
                                        ->label('Especialidade')
                                        ->options(self::SPECIALTIES)
                                        ->searchable()
                                        ->native(false),
                                ]),
                            ]),
                        Forms\Components\Section::make('Biografia')
                            ->icon('heroicon-o-pencil-square')
                            ->collapsed()
                            ->schema([
                                Forms\Components\Textarea::make('bio')
                                    ->label('Apresentação')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Disponibilidade')
                            ->icon('heroicon-o-check-circle')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Dentista ativo')
                                    ->default(true)
                                    ->helperText('Dentistas inativos não aparecem no agendamento.'),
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
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Dentist $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Dentista')
                    ->description(fn (Dentist $record): string => $record->email ?: '—')
                    ->searchable(['name', 'email', 'cro_number'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Especialidade')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('cro_number')
                    ->label('CRO')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('appointments_count')
                    ->label('Consultas')
                    ->counts('appointments')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Ativo'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('specialty')
                    ->label('Especialidade')
                    ->options(self::SPECIALTIES)
                    ->multiple(),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativo'),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Cadastrado de'),
                        Forms\Components\DatePicker::make('until')->label('Cadastrado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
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
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Dentistas ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\ImageEntry::make('avatar')
                                ->label('')
                                ->circular()
                                ->defaultImageUrl(fn (Dentist $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('specialty')->label('Especialidade')->badge()->color('primary')->placeholder('—'),
                                Infolists\Components\TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->copyable()->placeholder('—'),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('cro_number')->label('CRO')->placeholder('—'),
                                Infolists\Components\IconEntry::make('is_active')->label('Ativo')->boolean(),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Estatísticas')
                    ->schema([
                        Infolists\Components\TextEntry::make('appointments_count')
                            ->label('Total de consultas')
                            ->state(fn (Dentist $record): int => $record->appointments()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('treatments_count')
                            ->label('Planos de tratamento')
                            ->state(fn (Dentist $record): int => $record->treatments()->count())
                            ->badge()
                            ->color('warning'),
                        Infolists\Components\TextEntry::make('created_at')->label('Cadastrado em')->dateTime('d/m/Y'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Biografia')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('bio')->label('')->placeholder('Sem biografia.'),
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
            'index'  => Pages\ListDentists::route('/'),
            'create' => Pages\CreateDentist::route('/create'),
            'view'   => Pages\ViewDentist::route('/{record}'),
            'edit'   => Pages\EditDentist::route('/{record}/edit'),
        ];
    }
}
