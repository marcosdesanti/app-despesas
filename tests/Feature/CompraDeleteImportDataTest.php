<?php

namespace Tests\Feature;

use App\Filament\Resources\CompraResource;
use App\Models\Compra;
use App\Models\Estabelecimento;
use App\Models\NfceImportLog;
use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompraDeleteImportDataTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Estabelecimento $estabelecimento;
    private string $chave;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->estabelecimento = Estabelecimento::factory()->create();
        $this->chave = '35200600012345678900550010000000011515100001';
    }

    public function test_remove_preview_e_log_concluido_mas_mantem_log_de_erro(): void
    {
        $compra = Compra::create([
            'user_id' => $this->user->id,
            'estabelecimento_id' => $this->estabelecimento->id,
            'chave_acesso_nfce' => $this->chave,
            'data_compra' => now()->toDateString(),
            'valor_total' => 100.00,
            'status' => 'confirmada',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'chave_acesso' => $this->chave,
            'status' => 'used',
        ]);
        $erro = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'chave_acesso' => $this->chave,
            'status' => 'error',
        ]);

        NfceImportLog::create([
            'user_id' => $this->user->id,
            'token' => $preview->token,
            'url' => 'https://example.com/?p=' . $this->chave,
            'status' => 'completed',
        ]);
        NfceImportLog::create([
            'user_id' => $this->user->id,
            'token' => $erro->token,
            'url' => 'https://example.com/?p=' . $this->chave,
            'status' => 'error',
        ]);

        CompraResource::deleteRelatedImportData($compra);

        $this->assertDatabaseMissing('nfce_previews', ['id' => $preview->id]);
        $this->assertDatabaseMissing('nfce_previews', ['id' => $erro->id]);
        $this->assertDatabaseMissing('nfce_import_logs', ['status' => 'completed', 'token' => $preview->token]);
        $this->assertDatabaseHas('nfce_import_logs', ['status' => 'error', 'token' => $erro->token]);
    }

    public function test_compra_sem_chave_nao_propaga(): void
    {
        $compra = Compra::create([
            'user_id' => $this->user->id,
            'estabelecimento_id' => $this->estabelecimento->id,
            'chave_acesso_nfce' => null,
            'data_compra' => now()->toDateString(),
            'valor_total' => 100.00,
            'status' => 'confirmada',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'chave_acesso' => $this->chave,
            'status' => 'completed',
        ]);

        CompraResource::deleteRelatedImportData($compra);

        $this->assertDatabaseHas('nfce_previews', ['id' => $preview->id]);
    }

    public function test_remove_multiplos_previews_da_mesma_chave(): void
    {
        $compra = Compra::create([
            'user_id' => $this->user->id,
            'estabelecimento_id' => $this->estabelecimento->id,
            'chave_acesso_nfce' => $this->chave,
            'data_compra' => now()->toDateString(),
            'valor_total' => 100.00,
            'status' => 'confirmada',
        ]);

        $p1 = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'chave_acesso' => $this->chave,
            'status' => 'used',
        ]);
        $p2 = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'chave_acesso' => $this->chave,
            'status' => 'completed',
        ]);

        NfceImportLog::create([
            'user_id' => $this->user->id,
            'token' => $p1->token,
            'url' => 'https://example.com/?p=' . $this->chave,
            'status' => 'completed',
        ]);

        CompraResource::deleteRelatedImportData($compra);

        $this->assertDatabaseMissing('nfce_previews', ['id' => $p1->id]);
        $this->assertDatabaseMissing('nfce_previews', ['id' => $p2->id]);
        $this->assertDatabaseMissing('nfce_import_logs', ['token' => $p1->token]);
    }
}
