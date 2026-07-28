<?php

namespace App\Filament\Resources\TiposConta\Pages;

use App\Filament\Resources\TiposConta\TipoContaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTipoContas extends ManageRecords
{
    protected static string $resource = TipoContaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
