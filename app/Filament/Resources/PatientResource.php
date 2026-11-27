<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PatientResource\Pages;
use App\Filament\Resources\PatientResource\RelationManagers;
use App\Models\Patient;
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

class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Clínica';
    protected static ?string $navigationLabel = 'Pacientes';
    protected static ?string $modelLabel = 'Paciente';
    protected static ?string $pluralModelLabel = 'Pacientes';
    protected static ?int $navigationSort = 1;

    protected const STATUSES = [
        'active'   => 'Ativo',
        'inactive' => 'Inativo',
    ];

    protected const GENDERS = [
        'male'         => 'Masculino',
        'female'       => 'Feminino',
        'not_informed' => 'Não informado',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'cpf', 'phone'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'CPF'     => $record->cpf ?: '—',
            'Email'   => $record->email ?: '—',
            'Cidade'  => $record->city ?: '—',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados do paciente')
                    ->description('Informações de contato e identificação.')
                    ->icon('heroicon-o-identification')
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
                            ->maxLength(150),
                        Forms\Components\TextInput::make('cpf')
                            ->label('CPF')
                            ->mask('999.999.999-99')
                            ->maxLength(14),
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
                        Forms\Components\DatePicker::make('birth_date')
                            ->label('Data de nascimento')
                            ->displayFormat('d/m/Y')
                            ->maxDate(now()),
                        Forms\Components\Select::make('gender')
                            ->label('Gênero')
                            ->options(self::GENDERS)
                            ->default('not_informed')
                            ->native(false),
                        Forms\Components\TextInput::make('city')
                            ->label('Cidade')
                            ->maxLength(120),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('active')
                            ->native(false)
                            ->required(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Endereço')
                    ->icon('heroicon-o-map-pin')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('address')
                            ->label('Endereço completo')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Histórico médico & observações')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('medical_history')
                            ->label('Histórico médico / Alergias')
                            ->rows(4)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas internas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Patient $record): string => 'https://ui-avatars.com/api/?background=0d9488&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Paciente')
                    ->description(fn (Patient $record): string => $record->email ?: ($record->phone ?: '—'))
                    ->searchable(['name', 'email', 'cpf', 'phone'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('cpf')
                    ->label('CPF')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('city')
                    ->label('Cidade')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('appointments_count')
                    ->label('Consultas')
                    ->counts('appointments')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('gender')
                    ->label('Gênero')
                    ->options(self::GENDERS),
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
                        ->action(fn ($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Pacientes ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inactive']))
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
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\ImageEntry::make('avatar')
                                ->label('')
                                ->circular()
                                ->defaultImageUrl(fn (Patient $record): string => 'https://ui-avatars.com/api/?background=0d9488&color=fff&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('cpf')->label('CPF')->placeholder('—'),
                                Infolists\Components\TextEntry::make('gender')
                                    ->label('Gênero')
                                    ->formatStateUsing(fn (string $state): string => self::GENDERS[$state] ?? $state),
                                Infolists\Components\TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->copyable()->placeholder('—'),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('birth_date')->label('Nascimento')->date('d/m/Y')->placeholder('—'),
                                Infolists\Components\TextEntry::make('city')->label('Cidade')->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('appointments_count')
                            ->label('Total de consultas')
                            ->state(fn (Patient $record): int => $record->appointments()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('treatments_count')
                            ->label('Planos de tratamento')
                            ->state(fn (Patient $record): int => $record->treatments()->count())
                            ->badge()
                            ->color('warning'),
                        Infolists\Components\TextEntry::make('total_spent')
                            ->label('Total faturado')
                            ->state(fn (Patient $record): string => 'R$ ' . number_format((float) $record->appointments()->whereNotNull('price')->sum('price'), 2, ',', '.')),
                        Infolists\Components\TextEntry::make('created_at')->label('Paciente desde')->date('d/m/Y'),
                    ])
                    ->columns(4),
                Infolists\Components\Section::make('Histórico médico')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('medical_history')->label('')->placeholder('Sem histórico registrado.'),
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
            RelationManagers\AppointmentsRelationManager::class,
            RelationManagers\TreatmentsRelationManager::class,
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
            'index'  => Pages\ListPatients::route('/'),
            'create' => Pages\CreatePatient::route('/create'),
            'view'   => Pages\ViewPatient::route('/{record}'),
            'edit'   => Pages\EditPatient::route('/{record}/edit'),
        ];
    }
}
