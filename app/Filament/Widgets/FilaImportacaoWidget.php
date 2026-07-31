<?php

namespace App\Filament\Widgets;

use App\Models\NfcePreview;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FilaImportacaoWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Aguardando', NfcePreview::where('status', 'pending')->count())
                ->description('Importações pendentes')
                ->color('gray'),
            Stat::make('Processando', NfcePreview::where('status', 'processing')->count())
                ->description('Em andamento')
                ->color('warning'),
            Stat::make('Concluídas (hoje)', NfcePreview::where('status', 'completed')
                ->whereDate('created_at', today())
                ->count())
                ->description('Importações finalizadas hoje')
                ->color('success'),
            Stat::make('Com erro', NfcePreview::where('status', 'error')->count())
                ->description('Precisam de atenção')
                ->color('danger'),
        ];
    }
}
