<?php

namespace App\Filament\Resources\LimiteMensals\Pages;

use App\Filament\Resources\LimiteMensals\LimiteMensalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLimiteMensals extends ManageRecords
{
    protected static string $resource = LimiteMensalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
