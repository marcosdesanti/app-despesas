<?php

namespace App\Console\Commands;

use App\Models\NfcePreview;
use Illuminate\Console\Command;

class LimparNfcePreviews extends Command
{
    protected $signature = 'nfce:limpar-previews';
    protected $description = 'Remove previews expirados ou usados mais antigos que 24h';

    public function handle(): void
    {
        NfcePreview::whereIn('status', ['expired', 'used'])
            ->where('updated_at', '<', now()->subDay())
            ->delete();

        NfcePreview::where('data_expiracao', '<', now())
            ->where('status', '!=', 'used')
            ->update(['status' => 'expired']);

        $this->info('Previews limpos com sucesso.');
    }
}
