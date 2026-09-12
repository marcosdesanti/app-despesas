<?php

namespace App\Filament\Resources\ProdutoResource\Pages;

use App\Filament\Resources\ProdutoResource;
use App\Services\Produto\ProdutoImagemService;
use Filament\Resources\Pages\EditRecord;

class EditProduto extends EditRecord
{
    protected static string $resource = ProdutoResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record !== null
            && filled($this->record->imagem)
            && ! str_starts_with($this->record->imagem, '/storage/')
        ) {
            $data['imagem_url'] = $this->record->imagem;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ProdutoImagemService::reconciliarImagem($data, $this->record);
    }
}
