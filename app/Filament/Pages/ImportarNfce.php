<?php

namespace App\Filament\Pages;

use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use App\Services\Nfce\ConfirmarCompraService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use UnitEnum;

class ImportarNfce extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static ?string $title = 'Importar NFC-e';

    protected static ?string $slug = 'importar-nfce';

    protected string $view = 'filament.pages.importar-nfce';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';
    protected static ?int $navigationSort = 0;

    public ?string $url = '';

    public ?NfcePreview $preview = null;

    public string $status = 'form';

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                TextInput::make('url')
                    ->label('Link da NFC-e')
                    ->placeholder('https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=432...')
                    ->required()
                    ->helperText('Cole o link completo da nota fiscal eletrônica. O sistema extrairá a chave de 44 dígitos automaticamente.'),
            ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $chave = $this->extrairChave($data['url']);

        if (! $chave || strlen($chave) !== 44) {
            Notification::make()
                ->title('URL inválida')
                ->body('Não foi possível extrair uma chave de 44 dígitos da URL informada.')
                ->danger()
                ->send();
            return;
        }

        $this->preview = NfcePreview::create([
            'user_id' => auth()->id(),
            'chave_acesso' => $chave,
            'token' => (string) Str::uuid(),
            'status' => 'pending',
            'estabelecimento_json' => [],
            'itens_json' => [],
            'data_expiracao' => now()->addHour(),
        ]);

        FetchNfceXmlJob::dispatch(
            (int) auth()->id(),
            $this->preview->chave_acesso,
            $this->preview->token,
        );

        $this->status = 'loading';
    }

    public function verificarPreview(): void
    {
        $this->preview->refresh();

        if ($this->preview->status === 'ready') {
            $this->status = 'preview';
        } elseif ($this->preview->status === 'error') {
            $this->status = 'error';
        }
    }

    public function confirmar(): void
    {
        $service = app(ConfirmarCompraService::class);
        $compra = $service->confirmar(auth()->user(), $this->preview->token, []);

        Notification::make()
            ->title('Compra importada com sucesso!')
            ->success()
            ->send();

        $this->redirect(\App\Filament\Resources\CompraResource::getUrl('edit', ['record' => $compra]));
    }

    public function resetar(): void
    {
        $this->preview = null;
        $this->status = 'form';
    }

    protected function extrairChave(string $url): ?string
    {
        $parsed = parse_url($url);
        parse_str($parsed['query'] ?? '', $query);
        $p = $query['p'] ?? '';
        $primeiroSegmento = explode('|', $p)[0];
        $digits = preg_replace('/\D/', '', $primeiroSegmento);
        return strlen($digits) === 44 ? $digits : null;
    }

}
