<?php

namespace App\Filament\Pages;

use App\Jobs\FetchNfceXmlJob;
use App\Models\Categoria;
use App\Models\Conta;
use App\Models\NfcePreview;
use App\Services\Compra\FinalizarCompraService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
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

    public ?int $conta_id = null;
    public ?int $categoria_id = null;
    public ?int $numero_parcelas = 1;
    public ?string $data_compra = null;

    public array $itens = [];

    public function mount(): void
    {
        $this->conta_id = Conta::whereRelation('users', 'user_id', auth()->id())->first()?->id;
        $this->categoria_id = Categoria::folhas()->first()?->id;
        $this->data_compra = now()->toDateString();
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Wizard::make([
                    Step::make('Importar')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->description('Cole o link da NFC-e')
                        ->schema([
                            TextInput::make('url')
                                ->id('nfce-url')
                                ->label('Link da NFC-e')
                                ->placeholder('https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=432...')
                                ->required()
                                ->helperText('Cole o link completo da nota fiscal eletrônica.'),
                            Select::make('conta_id')
                                ->label('Conta padrão')
                                ->options(fn () => Conta::whereRelation('users', 'user_id', auth()->id())->pluck('nome', 'id'))
                                ->searchable()
                                ->preload(),
                            Select::make('categoria_id')
                                ->label('Categoria padrão')
                                ->options(fn () => Categoria::folhas()->pluck('nome', 'id'))
                                ->searchable()
                                ->preload(),
                        ])
                        ->afterValidation(function (ImportarNfce $livewire) {
                            $livewire->submit();
                        }),
                    Step::make('Prévia')
                        ->icon('heroicon-m-eye')
                        ->description('Revise os itens da nota')
                        ->schema([
                            View::make('filament.pages.wizard-preview'),
                        ]),
                    Step::make('Confirmar')
                        ->icon('heroicon-m-check')
                        ->description('Configure a importação')
                        ->schema([
                            Repeater::make('itens')
                                ->label('Produtos da nota')
                                ->helperText('Preencha o código de barras (EAN) quando a importação não trouxer automaticamente.')
                                ->schema([
                                    TextInput::make('nome')
                                        ->label('Produto')
                                        ->disabled()
                                        ->dehydrated(),
                                    TextInput::make('ean')
                                        ->label('Código de barras (EAN)')
                                        ->numeric()
                                        ->maxLength(14)
                                        ->placeholder('Ex.: 7891000100101'),
                                ])
                                ->columns(2)
                                ->reorderable(false)
                                ->addable(false)
                                ->deletable(false),
                            DatePicker::make('data_compra')
                                ->label('Data da compra')
                                ->displayFormat('d/m/Y')
                                ->required()
                                ->default(now()),
                            Select::make('conta_id')
                                ->label('Conta')
                                ->options(fn () => Conta::whereRelation('users', 'user_id', auth()->id())->pluck('nome', 'id'))
                                ->searchable()
                                ->preload(),
                            Select::make('categoria_id')
                                ->label('Categoria')
                                ->options(fn () => Categoria::folhas()->pluck('nome', 'id'))
                                ->searchable()
                                ->preload(),
                            Select::make('numero_parcelas')
                                ->label('Parcelas')
                                ->options(array_combine(range(1, 12), range(1, 12)))
                                ->default(1)
                                ->required(),
                        ]),
                ])
                    ->nextAction(
                        fn (Action $action) => $action->visible(
                            fn () => !$this->preview || $this->preview->isCompleted()
                        ),
                    )
                    ->submitAction(new HtmlString(
                        Blade::render(<<<'BLADE'
                            <x-filament::button wire:click="finalizar" size="lg" color="success" icon="heroicon-m-check">
                                Finalizar importação
                            </x-filament::button>
                        BLADE)
                    )),
            ]);
    }

    public function submit(): void
    {
        $chave = $this->extrairChave($this->url);

        if (! $chave || strlen($chave) !== 44) {
            Notification::make()
                ->title('URL inválida')
                ->body('Não foi possível extrair uma chave de 44 dígitos da URL informada.')
                ->danger()
                ->send();
            throw new Halt();
        }

        if ($this->preview) {
            $this->preview->delete();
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
            $this->url,
            $this->preview->token,
        );

        $this->itens = [];
    }

    protected function fillItens(): void
    {
        $this->itens = collect($this->preview?->itens_json ?? [])
            ->map(fn (array $item) => [
                'nome' => $item['nome'],
                'ean' => $item['ean'] ?? null,
            ])
            ->all();
    }

    public function verificarPreview(): void
    {
        if (!$this->preview) return;
        $this->preview->refresh();
        $this->fillItens();
    }

    public function finalizar(): void
    {
        $dados = $this->form->getState();

        $itens = collect($dados['itens'] ?? []);

        $eanProdutos = $itens
            ->filter(fn (array $item) => !empty($item['ean']))
            ->pluck('ean', 'nome')
            ->all();

        $service = app(FinalizarCompraService::class);
        try {
            $compra = $service->finalizar(auth()->user(), $this->preview->token, [
                'conta_id' => $dados['conta_id'] ?? $this->conta_id,
                'categoria_id' => $dados['categoria_id'] ?? $this->categoria_id,
                'numero_parcelas' => $dados['numero_parcelas'] ?? 1,
                'data_compra' => $dados['data_compra'] ?? now()->toDateString(),
                'ean_produtos' => $eanProdutos,
            ]);
        } catch (\RuntimeException $e) {
            Notification::make()
                ->title('Erro ao importar')
                ->body($e->getMessage())
                ->danger()
                ->send();
            return;
        }

        Notification::make()
            ->title('Compra importada com sucesso!')
            ->success()
            ->send();

        $this->redirect(\App\Filament\Resources\CompraResource::getUrl('edit', ['record' => $compra]));
    }

    public function resetar(): void
    {
        if ($this->preview) {
            $this->preview->delete();
            $this->preview = null;
        }
        $this->url = '';
        $this->redirect(static::getUrl());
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
