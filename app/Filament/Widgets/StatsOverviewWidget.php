<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Treatment;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $revenueMonth = (float) Appointment::query()
            ->where('status', 'completed')
            ->whereMonth('scheduled_at', now()->month)
            ->whereYear('scheduled_at', now()->year)
            ->sum('price');

        $todayCount = Appointment::query()
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->whereDate('scheduled_at', today())
            ->count();

        return [
            Stat::make('Pacientes', (string) Patient::query()->count())
                ->description('Total de pacientes')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),
            Stat::make('Consultas hoje', (string) $todayCount)
                ->description('Agendadas e confirmadas')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color($todayCount > 0 ? 'info' : 'gray'),
            Stat::make('Faturamento mensal', 'R$ ' . number_format($revenueMonth, 2, ',', '.'))
                ->description('Consultas realizadas no mês')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),
            Stat::make('Tratamentos ativos', (string) Treatment::query()->where('status', 'active')->count())
                ->description('Planos em andamento')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('warning'),
        ];
    }
}
