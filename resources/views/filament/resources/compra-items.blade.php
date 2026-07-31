@php
    /** @var \App\Models\Compra $record */
    $itens = $record->itens()->with('produto')->get();
@endphp

@if ($itens->isEmpty())
    <p class="text-sm text-gray-500">Nenhum item registrado.</p>
@else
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
            @foreach ($itens as $item)
                <tr class="border-b dark:border-gray-700">
                    <td class="py-2">{{ $item->produto->nome ?? '?' }}</td>
                    <td class="text-right py-2">{{ number_format($item->quantidade, 3, ',', '.') }}</td>
                    <td class="text-right py-2">R$ {{ number_format($item->valor_unitario, 2, ',', '.') }}</td>
                    <td class="text-right py-2">R$ {{ number_format($item->valor_total, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
