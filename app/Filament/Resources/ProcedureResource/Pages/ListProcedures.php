<?php

namespace App\Filament\Resources\ProcedureResource\Pages;

use App\Filament\Resources\ProcedureResource;
use App\Models\Procedure;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProcedures extends ListRecords
{
    protected static string $resource = ProcedureResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $categories = [
            'Preventivo', 'Restaurador', 'Cirúrgico', 'Endodontia',
            'Estético', 'Ortodontia', 'Implante', 'Prótese',
        ];

        $tabs = [
            'all' => Tab::make('Todos')->badge(Procedure::count()),
        ];

        foreach ($categories as $cat) {
            $key = \Illuminate\Support\Str::slug($cat);
            $tabs[$key] = Tab::make($cat)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('category', $cat))
                ->badge(Procedure::where('category', $cat)->count());
        }

        return $tabs;
    }
}
