<?php

namespace App\Filament\Resources\TreatmentResource\Pages;

use App\Filament\Resources\TreatmentResource;
use App\Models\Treatment;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTreatments extends ListRecords
{
    protected static string $resource = TreatmentResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Treatment::where('status', $status)->count()
            : Treatment::count();

        return [
            'all'       => Tab::make('Todos')->badge($countFor(null)),
            'planning'  => Tab::make('Planejamento')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'planning'))
                ->badge($countFor('planning'))->badgeColor('info'),
            'active'    => Tab::make('Em andamento')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge($countFor('active'))->badgeColor('primary'),
            'completed' => Tab::make('Concluídos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed'))
                ->badge($countFor('completed'))->badgeColor('success'),
            'cancelled' => Tab::make('Cancelados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($countFor('cancelled'))->badgeColor('danger'),
        ];
    }
}
