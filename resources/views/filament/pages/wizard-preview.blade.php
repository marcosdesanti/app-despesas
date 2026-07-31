@php
    /** @var \App\Models\NfcePreview|null $preview */
    $preview = $this->preview;
@endphp

@if (!$preview || (!$preview->isCompleted() && !$preview->isError()))
    <div wire:poll.2s="verificarPreview" class="flex flex-col items-center justify-center py-12 space-y-4">
        <x-filament::loading-indicator class="h-8 w-8" />
        <p class="text-sm text-gray-500">Buscando dados da NFC-e...</p>
        <p class="text-xs text-gray-400">Aguardando processamento da nota fiscal</p>

        <div class="flex gap-3 mt-2">
            <x-filament::button wire:click="verificarPreview" color="gray" size="sm" icon="heroicon-m-arrow-path">
                Verificar status
            </x-filament::button>
            <x-filament::button wire:click="resetar" color="gray" size="sm">
                Cancelar
            </x-filament::button>
        </div>
    </div>
@elseif ($preview->isError())
    <div class="flex flex-col items-center justify-center py-8 space-y-4">
        <x-filament::callout color="danger" heading="Erro ao processar NFC-e">
            {{ $preview->error_message ?? 'Não foi possível processar a nota fiscal. Verifique a URL e tente novamente.' }}
        </x-filament::callout>
        <x-filament::button wire:click="resetar" color="gray">
            Tentar novamente
        </x-filament::button>
    </div>
@else
    <div class="space-y-6">
        <x-filament::section heading="Estabelecimento">
            <dl class="grid grid-cols-2 gap-2 text-sm">
                <dt class="text-gray-500">Nome:</dt>
                <dd>{{ $preview->estabelecimento_json['nome'] ?? '-' }}</dd>
                <dt class="text-gray-500">CNPJ:</dt>
                <dd>{{ $preview->estabelecimento_json['cnpj'] ?? '-' }}</dd>
                <dt class="text-gray-500">Endereço:</dt>
                <dd>{{ $preview->estabelecimento_json['endereco'] ?? '-' }}</dd>
                @if ($preview->forma_pagamento)
                    <dt class="text-gray-500">Forma de pagamento:</dt>
                    <dd>{{ $preview->forma_pagamento }}</dd>
                @endif
            </dl>
        </x-filament::section>

        @php $qtdeItens = count($preview->itens_json ?? []); @endphp
        <x-filament::section heading="Itens ({{ $qtdeItens }})">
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

        <div class="flex justify-end">
            <x-filament::button wire:click="resetar" color="gray" size="sm">
                Cancelar
            </x-filament::button>
        </div>
    </div>
@endif
