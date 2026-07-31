<?php

namespace App\Filament\Resources\NfcePreviewResource\Pages;

use App\Filament\Resources\NfcePreviewResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNfcePreview extends EditRecord
{
    protected static string $resource = NfcePreviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
