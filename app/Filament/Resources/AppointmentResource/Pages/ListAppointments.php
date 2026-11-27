<?php

namespace App\Filament\Resources\AppointmentResource\Pages;

use App\Filament\Resources\AppointmentResource;
use App\Filament\Widgets\AppointmentStatsWidget;
use App\Models\Appointment;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAppointments extends ListRecords
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            AppointmentStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Appointment::where('status', $status)->count()
            : Appointment::count();

        return [
            'all'       => Tab::make('Todas')->badge($countFor(null)),
            'scheduled' => Tab::make('Agendadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'scheduled'))
                ->badge($countFor('scheduled'))->badgeColor('info'),
            'confirmed' => Tab::make('Confirmadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'confirmed'))
                ->badge($countFor('confirmed'))->badgeColor('primary'),
            'completed' => Tab::make('Realizadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed'))
                ->badge($countFor('completed'))->badgeColor('success'),
            'cancelled' => Tab::make('Canceladas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($countFor('cancelled'))->badgeColor('danger'),
            'no_show'   => Tab::make('Não compareceu')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'no_show'))
                ->badge($countFor('no_show'))->badgeColor('warning'),
        ];
    }
}
