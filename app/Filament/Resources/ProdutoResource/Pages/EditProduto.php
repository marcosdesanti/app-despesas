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
        if ($this->record !== null && filled($this->record->imagem)) {
            if (str_starts_with($this->record->imagem, 'http')) {
                $data['imagem_url'] = $this->record->imagem;
            } elseif (str_starts_with($this->record->imagem, '/storage/')) {
                $data['imagem_arquivo'] = substr($this->record->imagem, strlen('/storage/'));
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ProdutoImagemService::reconciliarImagem($data, $this->record);
    }
}
