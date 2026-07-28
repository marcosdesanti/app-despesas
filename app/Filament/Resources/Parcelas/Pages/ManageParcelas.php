<?php

namespace App\Filament\Resources\Parcelas\Pages;

use App\Filament\Resources\Parcelas\ParcelaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageParcelas extends ManageRecords
{
    protected static string $resource = ParcelaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
