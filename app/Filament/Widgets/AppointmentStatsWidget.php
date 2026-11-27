<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AppointmentStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $revenueMonth = (float) Appointment::where('status', 'completed')
            ->whereMonth('scheduled_at', now()->month)
            ->whereYear('scheduled_at', now()->year)
            ->sum('price');

        $pending  = Appointment::whereIn('status', ['scheduled', 'confirmed'])->count();
        $avgPrice = (float) Appointment::where('status', 'completed')->avg('price');

        return [
            Stat::make('Faturamento do mês', 'R$ ' . number_format($revenueMonth, 2, ',', '.'))
                ->description('Consultas realizadas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Pendentes de atendimento', (string) $pending)
                ->description('Agendadas + confirmadas')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'gray'),
            Stat::make('Ticket médio', 'R$ ' . number_format($avgPrice, 2, ',', '.'))
                ->description('Por consulta realizada')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),
        ];
    }
}
