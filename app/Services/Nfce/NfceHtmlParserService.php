<?php

namespace App\Services\Nfce;

use DOMDocument;
use DOMNode;
use DOMXPath;

class NfceHtmlParserService
{
    public function parse(string $html): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        $xpath = new DOMXPath($dom);

        $isCompleta = $xpath->query("//div[@id='Emitente']")->length > 0;

        if ($isCompleta) {
            return $this->parseCompleta($xpath);
        }

        return $this->parseResumida($xpath);
    }

    private function parseCompleta(DOMXPath $xpath): array
    {
        return [
            'estabelecimento' => $this->extrairEstabelecimentoCompleta($xpath),
            'itens' => $this->extrairItensCompleta($xpath),
            'valor_total' => $this->extrairValorTotalCompleta($xpath),
            'chave_acesso' => $this->extrairChaveAcessoCompleta($xpath),
            'forma_pagamento' => $this->extrairFormaPagamento($xpath),
        ];
    }

    private function extrairEstabelecimentoCompleta(DOMXPath $xpath): array
    {
        $emitDiv = $xpath->query("//div[@id='Emitente']");
        if ($emitDiv->length === 0) {
            return ['cnpj' => '', 'nome' => '', 'nome_fiscal' => '', 'nome_fantasia' => '', 'endereco' => ''];
        }

        $ctx = $emitDiv->item(0);

        $cnpj = $this->extrairLabelSpan($xpath, $ctx, 'CNPJ');
        $nome = $this->extrairLabelSpan($xpath, $ctx, 'Nome / Razão Social');
        $fantasia = $this->extrairLabelSpan($xpath, $ctx, 'Nome Fantasia');
        $logradouro = $this->extrairLabelSpan($xpath, $ctx, 'Endereço');
        $bairro = $this->extrairLabelSpan($xpath, $ctx, 'Bairro / Distrito');
        $municipio = $this->extrairLabelSpan($xpath, $ctx, 'Município');
        $uf = $this->extrairLabelSpan($xpath, $ctx, 'UF');

        $endParts = array_filter([$logradouro, $bairro, $municipio, $uf]);
        $endereco = implode(' - ', $endParts);

        return [
            'cnpj' => preg_replace('/\D/', '', $cnpj),
            'nome' => $nome,
            'nome_fiscal' => $nome,
            'nome_fantasia' => $fantasia,
            'endereco' => $endereco,
        ];
    }

    private function extrairItensCompleta(DOMXPath $xpath): array
    {
        $itens = [];
        $toggleTables = $xpath->query("//div[@id='Prod']//table[contains(@class,'toggle')]");
        $toggableTables = $xpath->query("//div[@id='Prod']//table[contains(@class,'toggable')]");

        $count = min($toggleTables->length, $toggableTables->length);

        for ($i = 0; $i < $count; $i++) {
            $summary = $toggleTables->item($i);
            $detail = $toggableTables->item($i);

            $nome = '';
            $nomeNodes = $xpath->query(".//td[contains(@class,'fixo-prod-serv-descricao')]/span", $summary);
            if ($nomeNodes->length > 0) {
                $nome = trim($nomeNodes->item(0)->textContent);
            }

            $qtd = 1.0;
            $qtdNodes = $xpath->query(".//td[contains(@class,'fixo-prod-serv-qtd')]/span", $summary);
            if ($qtdNodes->length > 0) {
                $qtd = (float) str_replace(',', '.', str_replace('.', '', trim($qtdNodes->item(0)->textContent)));
            }

            $vlUnit = 0;
            $vlUnitNodes = $xpath->query(".//td[contains(@class,'fixo-prod-serv-vb')]/span", $summary);
            if ($vlUnitNodes->length > 0) {
                $v = trim($vlUnitNodes->item(0)->textContent);
                $vlUnit = (float) str_replace(['.', ','], ['', '.'], $v);
            }

            $ean = null;
            $eanLabel = $this->findLabelNode($xpath, $detail, 'Código EAN Comercial');
            if ($eanLabel) {
                $eanSpan = $xpath->query("following-sibling::span[1]", $eanLabel);
                if ($eanSpan->length > 0) {
                    $eanValue = trim($eanSpan->item(0)->textContent);
                    if ($eanValue !== '' && strtoupper($eanValue) !== 'SEM GTIN') {
                        $ean = $eanValue;
                    }
                }
            }

            $qtdDetail = $qtd;
            $qtdLabel = $this->findLabelNode($xpath, $detail, 'Quantidade Comercial');
            if ($qtdLabel) {
                $qtdSpan = $xpath->query("following-sibling::span[1]", $qtdLabel);
                if ($qtdSpan->length > 0) {
                    $qtdVal = trim($qtdSpan->item(0)->textContent);
                    if ($qtdVal !== '') {
                        $qtdDetail = (float) str_replace(',', '.', str_replace('.', '', $qtdVal));
                    }
                }
            }

            $vlTotal = $vlUnit * $qtdDetail;
            $totalLabel = $this->findLabelNode($xpath, $detail, 'Valor Total Bruto');
            if ($totalLabel) {
                $totalSpan = $xpath->query("following-sibling::span[1]", $totalLabel);
                if ($totalSpan->length > 0) {
                    $tv = trim($totalSpan->item(0)->textContent);
                    if ($tv !== '') {
                        $vlTotal = (float) str_replace(['.', ','], ['', '.'], $tv);
                    }
                }
            }

            if ($nome !== '') {
                $itens[] = [
                    'ean' => $ean,
                    'nome' => $nome,
                    'quantidade' => $qtdDetail,
                    'valor_unitario' => $vlUnit,
                    'valor_total' => $vlTotal,
                ];
            }
        }

        return $itens;
    }

    private function extrairValorTotalCompleta(DOMXPath $xpath): float
    {
        $totalNodes = $xpath->query("//label[contains(text(),'Valor Total da Nota Fiscal')]/following-sibling::span[1]");
        if ($totalNodes->length > 0) {
            $v = trim($totalNodes->item(0)->textContent);
            return (float) str_replace(['.', ','], ['', '.'], $v);
        }
        return 0;
    }

    private function extrairChaveAcessoCompleta(DOMXPath $xpath): string
    {
        $chaveNodes = $xpath->query("//span[contains(@class,'chave')]");
        if ($chaveNodes->length > 0) {
            return preg_replace('/\D/', '', $chaveNodes->item(0)->textContent);
        }
        $headerNodes = $xpath->query("//label[contains(text(),'Chave de acesso')]/following-sibling::span[1]");
        if ($headerNodes->length > 0) {
            return preg_replace('/\D/', '', $headerNodes->item(0)->textContent);
        }
        return '';
    }

    private function extrairFormaPagamento(DOMXPath $xpath): string
    {
        $pagNodes = $xpath->query("//legend[contains(text(),'Formas de Pagamento')]/ancestor::fieldset//table[contains(@class,'toggle')]//span");
        if ($pagNodes->length > 0) {
            $texto = trim($pagNodes->item(0)->textContent);
            if (preg_match('/\d+\s*-\s*(.+)/', $texto, $m)) {
                return trim($m[1]);
            }
            return $texto;
        }
        return '';
    }

    private function extrairLabelSpan(DOMXPath $xpath, DOMNode $ctx, string $labelText): string
    {
        $nodes = $xpath->query(".//label[contains(text(),'" . str_replace("'", "\\'", $labelText) . "')]/following-sibling::span[1]", $ctx);
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->textContent);
        }
        return '';
    }

    private function findLabelNode(DOMXPath $xpath, DOMNode $ctx, string $labelText): ?DOMNode
    {
        $nodes = $xpath->query(".//label[contains(text(),'" . str_replace("'", "\\'", $labelText) . "')]", $ctx);
        if ($nodes->length > 0) {
            return $nodes->item(0);
        }
        return null;
    }

    private function parseResumida(DOMXPath $xpath): array
    {
        $estabelecimento = $this->extrairEstabelecimentoResumida($xpath);
        $itens = $this->extrairItensResumida($xpath);
        $valorTotal = $this->extrairValorTotalResumida($xpath);
        $chaveAcesso = $this->extrairChaveAcessoResumida($xpath);
        $formaPagamento = $this->extrairFormaPagamentoResumida($xpath);
        $telefone = $this->extrairTelefoneResumida($xpath);

        return [
            'estabelecimento' => $estabelecimento,
            'itens' => $itens,
            'valor_total' => $valorTotal,
            'chave_acesso' => $chaveAcesso,
            'forma_pagamento' => $formaPagamento,
            'telefone' => $telefone,
        ];
    }

    private function extrairEstabelecimentoResumida(DOMXPath $xpath): array
    {
        $nome = '';
        $nodes = $xpath->query("//*[@id='u20']");
        if ($nodes->length > 0) {
            $nome = trim($nodes->item(0)->textContent);
        }

        $cnpj = '';
        $textNodes = $xpath->query("//div[@class='text'][contains(text(),'CNPJ:')]");
        if ($textNodes->length > 0) {
            $texto = $textNodes->item(0)->textContent;
            if (preg_match('/CNPJ:\s*([\d\.\/\-]+)/', $texto, $m)) {
                $cnpj = preg_replace('/\D/', '', $m[1]);
            }
        }

        $endereco = '';
        $addrNodes = $xpath->query("//div[@class='txtCenter']/div[@class='text'][not(contains(text(),'CNPJ'))]");
        if ($addrNodes->length > 0) {
            $endereco = trim(preg_replace('/\s+/', ' ', $addrNodes->item(0)->textContent));
        }

        return [
            'cnpj' => $cnpj,
            'nome' => $nome,
            'nome_fiscal' => $nome,
            'nome_fantasia' => '',
            'endereco' => $endereco,
        ];
    }

    private function extrairItensResumida(DOMXPath $xpath): array
    {
        $itens = [];
        $rows = $xpath->query("//table[@id='tabResult']/tr");

        foreach ($rows as $row) {
            $nome = '';
            $nomeNodes = $xpath->query(".//span[@class='txtTit']", $row);
            if ($nomeNodes->length > 0) {
                $nome = trim($nomeNodes->item(0)->textContent);
            }

            $qtd = 1;
            $qtdNodes = $xpath->query(".//span[@class='Rqtd']", $row);
            if ($qtdNodes->length > 0) {
                $texto = $qtdNodes->item(0)->textContent;
                if (preg_match('/Qtde\.:\s*([\d,]+)/', $texto, $m)) {
                    $qtd = (float) str_replace(',', '.', $m[1]);
                }
            }

            $vlUnit = 0;
            $vlUnitNodes = $xpath->query(".//span[@class='RvlUnit']", $row);
            if ($vlUnitNodes->length > 0) {
                $texto = $vlUnitNodes->item(0)->textContent;
                if (preg_match('/([\d\.]+,\d{2})/', $texto, $m)) {
                    $vlUnit = (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }
            }

            $vlTotal = 0;
            $vlTotalNodes = $xpath->query(".//span[@class='valor']", $row);
            if ($vlTotalNodes->length > 0) {
                $vl = trim($vlTotalNodes->item(0)->textContent);
                $vlTotal = (float) str_replace(['.', ','], ['', '.'], $vl);
            }

            if ($nome !== '') {
                $itens[] = [
                    'ean' => null,
                    'nome' => $nome,
                    'quantidade' => $qtd,
                    'valor_unitario' => $vlUnit,
                    'valor_total' => $vlTotal,
                ];
            }
        }

        return $itens;
    }

    private function extrairValorTotalResumida(DOMXPath $xpath): float
    {
        $totalDivs = $xpath->query("//div[@id='totalNota']");
        if ($totalDivs->length > 0) {
            $linhas = $xpath->query(".//div[@id='linhaTotal']", $totalDivs->item(0));
            foreach ($linhas as $linha) {
                $texto = trim($linha->textContent);
                if (preg_match('/Valor a pagar.*?([\d.]+,\d{2})/s', $texto, $m)) {
                    return (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }
            }
            foreach ($linhas as $linha) {
                $texto = trim($linha->textContent);
                if (preg_match('/Valor total.*?([\d.]+,\d{2})/s', $texto, $m)) {
                    return (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }
            }
        }
        return 0;
    }

    private function extrairFormaPagamentoResumida(DOMXPath $xpath): string
    {
        $totalDivs = $xpath->query("//div[@id='totalNota']");
        if ($totalDivs->length === 0) return '';
        $linhas = $xpath->query(".//div[@id='linhaTotal']", $totalDivs->item(0));
        foreach ($linhas as $linha) {
            $texto = trim($linha->textContent);
            if (preg_match('/(Cartão|Dinheiro|Pix|Boleto|Crédito|Débito)/ui', $texto, $m)) {
                return $m[1];
            }
        }
        return '';
    }

    private function extrairTelefoneResumida(DOMXPath $xpath): string
    {
        $nodes = $xpath->query("//div[@id='u20']");
        if ($nodes->length === 0) return '';
        $texto = $nodes->item(0)->textContent;
        if (preg_match('/\b(\d{2}\s*\d{4,5}-?\d{4})\b/', $texto, $m)) {
            return preg_replace('/\D/', '', $m[1]);
        }
        return '';
    }

    private function extrairChaveAcessoResumida(DOMXPath $xpath): string
    {
        $chaveNodes = $xpath->query("//span[@class='chave']");
        if ($chaveNodes->length > 0) {
            return preg_replace('/\D/', '', $chaveNodes->item(0)->textContent);
        }
        return '';
    }
}
