<?php

namespace App\Filament\Resources\TiposCategoria\Pages;

use App\Filament\Resources\TiposCategoria\TipoCategoriaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTipoCategorias extends ManageRecords
{
    protected static string $resource = TipoCategoriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
