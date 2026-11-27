<?php

namespace App\Filament\Resources\DentistResource\Pages;

use App\Filament\Resources\DentistResource;
use App\Models\Dentist;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListDentists extends ListRecords
{
    protected static string $resource = DentistResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'      => Tab::make('Todos')->badge(Dentist::count()),
            'active'   => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(Dentist::where('is_active', true)->count())->badgeColor('success'),
            'inactive' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Dentist::where('is_active', false)->count())->badgeColor('danger'),
        ];
    }
}
