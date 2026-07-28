<?php

namespace Tests\Feature\Nfce;

use App\Services\Nfce\NfceParserService;
use Tests\TestCase;

class NfceParserServiceTest extends TestCase
{
    private NfceParserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NfceParserService();
    }

    public function test_parse_xml_returns_estabelecimento(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertArrayHasKey('estabelecimento', $result);
        $this->assertEquals('11222333000181', $result['estabelecimento']['cnpj']);
        $this->assertEquals('SUPERMERCADO BOM PRECO', $result['estabelecimento']['nome']);
        $this->assertStringContainsString('RUA DAS FLORES', $result['estabelecimento']['endereco']);
    }

    public function test_parse_xml_returns_itens(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertCount(3, $result['itens']);

        $this->assertEquals('7891000100101', $result['itens'][0]['ean']);
        $this->assertEquals('ARROZ TIO JOAO 5KG', $result['itens'][0]['nome']);
        $this->assertEquals(2.0, $result['itens'][0]['quantidade']);
        $this->assertEquals(25.90, $result['itens'][0]['valor_unitario']);
        $this->assertEquals(51.80, $result['itens'][0]['valor_total']);

        $this->assertEquals('7892000200202', $result['itens'][1]['ean']);
        $this->assertEquals('FEIJAO CARIOCA TIPO 1KG', $result['itens'][1]['nome']);

        $this->assertNull($result['itens'][2]['ean']);
        $this->assertEquals('PAO FRANCES KG', $result['itens'][2]['nome']);
    }

    public function test_parse_xml_returns_valor_total(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertEquals(83.30, $result['valor_total']);
    }

    public function test_parse_xml_returns_chave_acesso(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertNotEmpty($result['chave_acesso']);
    }

    public function test_parse_xml_sem_ean_retorna_null(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertNull($result['itens'][2]['ean']);
    }
}
