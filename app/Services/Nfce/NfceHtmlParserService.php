<?php

namespace App\Services\Nfce;

use DOMDocument;
use DOMXPath;

class NfceHtmlParserService
{
    public function parse(string $html): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        $xpath = new DOMXPath($dom);

        $estabelecimento = $this->extrairEstabelecimento($xpath);
        $itens = $this->extrairItens($xpath);
        $valorTotal = $this->extrairValorTotal($xpath);
        $chaveAcesso = $this->extrairChaveAcesso($xpath);

        return [
            'estabelecimento' => $estabelecimento,
            'itens' => $itens,
            'valor_total' => $valorTotal,
            'chave_acesso' => $chaveAcesso,
        ];
    }

    private function extrairEstabelecimento(DOMXPath $xpath): array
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
            'endereco' => $endereco,
        ];
    }

    private function extrairItens(DOMXPath $xpath): array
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

    private function extrairValorTotal(DOMXPath $xpath): float
    {
        $totalNodes = $xpath->query("//div[@id='totalNota']//span[@class='totalNumb']");
        foreach ($totalNodes as $node) {
            $texto = trim($node->textContent);
            if (preg_match('/^[\d\.]+,\d{2}$/', $texto)) {
                $prev = $node->previousSibling;
                while ($prev && $prev->nodeType !== XML_ELEMENT_NODE) {
                    $prev = $prev->previousSibling;
                }
                if ($prev) {
                    $label = trim($prev->textContent);
                    if (stripos($label, 'Valor a pagar') !== false) {
                        return (float) str_replace(['.', ','], ['', '.'], $texto);
                    }
                }
            }
        }

        foreach ($totalNodes as $node) {
            $texto = trim($node->textContent);
            if (preg_match('/^[\d\.]+,\d{2}$/', $texto)) {
                $prev = $node->previousSibling;
                while ($prev && $prev->nodeType !== XML_ELEMENT_NODE) {
                    $prev = $prev->previousSibling;
                }
                if ($prev) {
                    $label = trim($prev->textContent);
                    if (stripos($label, 'Valor total') !== false) {
                        return (float) str_replace(['.', ','], ['', '.'], $texto);
                    }
                }
            }
        }

        return 0;
    }

    private function extrairChaveAcesso(DOMXPath $xpath): string
    {
        $chaveNodes = $xpath->query("//span[@class='chave']");
        if ($chaveNodes->length > 0) {
            return preg_replace('/\D/', '', $chaveNodes->item(0)->textContent);
        }
        return '';
    }
}
