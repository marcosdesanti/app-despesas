<?php

namespace App\Filament\Resources\CartaoCreditos\Pages;

use App\Filament\Resources\CartaoCreditos\CartaoCreditoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCartaoCreditos extends ManageRecords
{
    protected static string $resource = CartaoCreditoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
