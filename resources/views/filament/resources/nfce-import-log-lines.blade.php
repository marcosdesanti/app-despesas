@php
    $lines = $getRecord()?->log_lines ?? [];
@endphp

<div class="space-y-1 font-mono text-sm">
    @forelse ($lines as $i => $line)
        <div class="flex gap-2 py-1 {{ $i > 0 ? 'border-t border-gray-100 dark:border-gray-700' : '' }}">
            <span class="text-gray-400 shrink-0 w-8 text-right">{{ $i + 1 }}</span>
            <span class="shrink-0">
                @switch($line['level'] ?? 'info')
                    @case('info')
                        <span class="text-primary-600 dark:text-primary-400">ℹ</span>
                        @break
                    @case('warning')
                        <span class="text-warning-600 dark:text-warning-400">⚠</span>
                        @break
                    @case('error')
                        <span class="text-danger-600 dark:text-danger-400">✖</span>
                        @break
                    @default
                        <span class="text-gray-400">?</span>
                @endswitch
            </span>
            <span class="text-gray-500 shrink-0 text-xs w-16">{{ \Carbon\Carbon::parse($line['created_at'])->format('H:i:s') }}</span>
            <span class="text-gray-800 dark:text-gray-200">{{ $line['message'] }}</span>
            @if (!empty($line['context']))
                <span class="text-gray-400 text-xs ml-2">{{ json_encode($line['context'], JSON_UNESCAPED_UNICODE) }}</span>
            @endif
        </div>
    @empty
        <p class="text-gray-400 italic">Nenhuma linha registrada.</p>
    @endforelse
</div>
