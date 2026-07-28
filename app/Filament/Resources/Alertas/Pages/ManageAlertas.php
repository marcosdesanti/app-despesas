<?php

namespace App\Filament\Resources\Alertas\Pages;

use App\Filament\Resources\Alertas\AlertaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAlertas extends ManageRecords
{
    protected static string $resource = AlertaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
