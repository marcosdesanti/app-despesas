<?php

namespace App\Filament\Resources\Transacaos\Pages;

use App\Filament\Resources\Transacaos\TransacaoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTransacaos extends ManageRecords
{
    protected static string $resource = TransacaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
