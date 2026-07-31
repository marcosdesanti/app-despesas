<?php

namespace Tests\Unit;

use App\Models\NfceImportLog;
use App\Models\User;
use App\Services\Nfce\NfceImportLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NfceImportLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_cria_log_com_status_processing(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();
        $url = 'https://exemplo.com/nfce';

        $logger = NfceImportLogger::start($user->id, $url, $token);

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertNotNull($log);
        $this->assertEquals($user->id, $log->user_id);
        $this->assertEquals($url, $log->url);
        $this->assertEquals('processing', $log->status);
        $this->assertEquals([], $log->log_lines);
    }

    public function test_info_adiciona_linha_ao_log(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        $logger = NfceImportLogger::start($user->id, 'http://teste.com', $token);
        $logger->info('Testando', ['key' => 'value']);

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertCount(1, $log->log_lines);
        $this->assertEquals('info', $log->log_lines[0]['level']);
        $this->assertEquals('Testando', $log->log_lines[0]['message']);
        $this->assertEquals(['key' => 'value'], $log->log_lines[0]['context']);
    }

    public function test_warning_adiciona_linha_warning(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        $logger = NfceImportLogger::start($user->id, 'http://teste.com', $token);
        $logger->warning('Alerta');

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertEquals('warning', $log->log_lines[0]['level']);
    }

    public function test_error_adiciona_linha_error(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        $logger = NfceImportLogger::start($user->id, 'http://teste.com', $token);
        $logger->error('Falhou');

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertEquals('error', $log->log_lines[0]['level']);
    }

    public function test_set_response_data(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        $logger = NfceImportLogger::start($user->id, 'http://teste.com', $token);
        $logger->setResponseData(['itens' => [['nome' => 'Produto']]]);

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertEquals(['itens' => [['nome' => 'Produto']]], $log->response_data);
    }

    public function test_finished_atualiza_status_e_duration(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        $logger = NfceImportLogger::start($user->id, 'http://teste.com', $token);
        usleep(1000);
        $logger->finished('error', 'Algo deu errado');

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertEquals('error', $log->status);
        $this->assertEquals('Algo deu errado', $log->error_message);
        $this->assertGreaterThan(0, $log->duration_ms);
    }

    public function test_start_com_token_existente_reusa_log(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        NfceImportLogger::start($user->id, 'http://primeiro.com', $token);
        NfceImportLogger::start($user->id, 'http://segundo.com', $token);

        $logs = NfceImportLog::where('token', $token)->get();

        $this->assertCount(1, $logs);
    }

    public function test_multiplas_linhas_ficam_em_ordem(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        $logger = NfceImportLogger::start($user->id, 'http://teste.com', $token);
        $logger->info('Passo 1');
        $logger->info('Passo 2');
        $logger->info('Passo 3');

        $log = NfceImportLog::where('token', $token)->first();

        $this->assertCount(3, $log->log_lines);
        $this->assertEquals('Passo 1', $log->log_lines[0]['message']);
        $this->assertEquals('Passo 2', $log->log_lines[1]['message']);
        $this->assertEquals('Passo 3', $log->log_lines[2]['message']);
    }
}
