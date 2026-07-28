<x-filament-panels::page>
    <x-filament-panels::form wire:submit="submit">
        {{ $this->form }}

        <div class="flex gap-4">
            <x-filament::button type="submit" wire:loading.attr="disabled" icon="heroicon-m-arrow-up-tray">
                Importar
            </x-filament::button>
        </div>
    </x-filament-panels::form>

    @if ($status === 'loading')
        <div class="mt-6 space-y-4">
            <div class="flex items-center gap-3 text-sm text-gray-500">
                <x-filament::loading-indicator class="h-5 w-5" />
                Buscando dados da NFC-e...
            </div>

            <div class="flex gap-4">
                <x-filament::button wire:click="verificarPreview" color="gray" icon="heroicon-m-arrow-path">
                    Verificar status
                </x-filament::button>

                <x-filament::button wire:click="resetar" color="gray">
                    Cancelar
                </x-filament::button>
            </div>
        </div>
    @endif

    @if ($status === 'preview' && $preview)
        <div class="mt-6 space-y-6">
            <h2 class="text-lg font-semibold">Prévia da compra</h2>

            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-m-building-storefront class="h-5 w-5" />
                        Estabelecimento
                    </div>
                </x-slot>

                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <dt class="text-gray-500">Nome:</dt>
                    <dd>{{ $preview->estabelecimento_json['nome'] ?? '-' }}</dd>
                    <dt class="text-gray-500">CNPJ:</dt>
                    <dd>{{ $preview->estabelecimento_json['cnpj'] ?? '-' }}</dd>
                    <dt class="text-gray-500">Endereço:</dt>
                    <dd>{{ $preview->estabelecimento_json['endereco'] ?? '-' }}</dd>
                </dl>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-m-shopping-bag class="h-5 w-5" />
                        Itens ({{ count($preview->itens_json ?? []) }})
                    </div>
                </x-slot>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700">
                            <th class="text-left py-2 font-medium text-gray-500">Produto</th>
                            <th class="text-right py-2 font-medium text-gray-500">Qtd</th>
                            <th class="text-right py-2 font-medium text-gray-500">Valor Unit.</th>
                            <th class="text-right py-2 font-medium text-gray-500">Valor Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview->itens_json ?? [] as $item)
                            <tr class="border-b dark:border-gray-700">
                                <td class="py-2">{{ $item['nome'] }}</td>
                                <td class="text-right py-2">{{ $item['quantidade'] }}</td>
                                <td class="text-right py-2">R$ {{ number_format($item['valor_unitario'], 2, ',', '.') }}</td>
                                <td class="text-right py-2">R$ {{ number_format($item['valor_total'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold">
                            <td class="py-3">Total</td>
                            <td></td>
                            <td></td>
                            <td class="text-right py-3 text-lg">R$ {{ number_format($preview->valor_total, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </x-filament::section>

            <div class="flex gap-4">
                <x-filament::button wire:click="confirmar" color="success" icon="heroicon-m-check">
                    Confirmar e importar
                </x-filament::button>

                <x-filament::button wire:click="resetar" color="gray">
                    Cancelar
                </x-filament::button>
            </div>
        </div>
    @endif

    @if ($status === 'error')
        <div class="mt-6 space-y-4">
            <x-filament::alert danger>
                <x-slot name="title">Erro ao processar NFC-e</x-slot>
                {{ $preview->error_message ?? 'Não foi possível processar a nota fiscal. Verifique a URL e tente novamente.' }}
            </x-filament::alert>

            <x-filament::button wire:click="resetar" color="gray">
                Tentar novamente
            </x-filament::button>
        </div>
    @endif
</x-filament-panels::page>
