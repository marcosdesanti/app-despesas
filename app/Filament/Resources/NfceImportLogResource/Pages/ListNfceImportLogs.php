<?php

namespace App\Filament\Resources\NfceImportLogResource\Pages;

use App\Filament\Resources\NfceImportLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNfceImportLogs extends ListRecords
{
    protected static string $resource = NfceImportLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
