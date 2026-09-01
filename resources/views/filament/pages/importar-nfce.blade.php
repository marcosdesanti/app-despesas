<x-filament-panels::page>
    {{ $this->form }}

    <div class="mt-4">
        <x-filament::button
            type="button"
            color="primary"
            icon="heroicon-m-camera"
            x-data
            x-on:click="window.initNfceQrScanner('qr-scanner', '#nfce-url')"
        >
            Ler QR code
        </x-filament::button>
    </div>

    <div id="qr-scanner" class="mt-4" hidden style="max-width: 400px;"></div>

    @if ($preview && $preview->isError())
        <div class="mt-6">
            <x-filament::callout color="danger" heading="Erro ao processar NFC-e">
                {{ $preview->error_message ?? 'Não foi possível processar a nota fiscal. Verifique a URL e tente novamente.' }}
            </x-filament::callout>

            <div class="mt-4">
                <x-filament::button wire:click="resetar" color="gray">
                    Tentar novamente
                </x-filament::button>
            </div>
        </div>
    @endif
</x-filament-panels::page>
