<?php

namespace App\Services\Nfce;

use SimpleXMLElement;

class NfceParserService
{
    private const NS = 'http://www.portalfiscal.inf.br/nfe';

    public function parse(string $xml): array
    {
        $nfe = simplexml_load_string($xml);
        $nfe->registerXPathNamespace('nfe', self::NS);

        $infNFe = $nfe->children(self::NS)->NFe->children(self::NS)->infNFe;

        $estabelecimento = $this->extrairEstabelecimento($infNFe);
        $itens = $this->extrairItens($infNFe);
        $valorTotal = (float) $infNFe->total->ICMSTot->vNF;

        $chaveAcesso = $this->extrairChaveAcesso($infNFe);

        return [
            'estabelecimento' => $estabelecimento,
            'itens' => $itens,
            'valor_total' => $valorTotal,
            'chave_acesso' => $chaveAcesso,
            'numero_nf' => (int) $infNFe->ide->nNF,
            'data_emissao' => (string) $infNFe->ide->dhEmi,
        ];
    }

    private function extrairEstabelecimento(SimpleXMLElement $infNFe): array
    {
        $emit = $infNFe->emit;

        $endereco = '';
        if ($emit->enderEmit) {
            $parts = [];
            if ($emit->enderEmit->xLgr) $parts[] = (string) $emit->enderEmit->xLgr;
            if ($emit->enderEmit->nro) $parts[] = (string) $emit->enderEmit->nro;
            if ($emit->enderEmit->xBairro) $parts[] = (string) $emit->enderEmit->xBairro;
            if ($emit->enderEmit->xMun) $parts[] = (string) $emit->enderEmit->xMun;
            if ($emit->enderEmit->UF) $parts[] = (string) $emit->enderEmit->UF;
            $endereco = implode(', ', $parts);
        }

        return [
            'cnpj' => preg_replace('/\D/', '', (string) $emit->CNPJ),
            'nome' => (string) ($emit->xFant ?: $emit->xNome),
            'nome_fiscal' => (string) $emit->xNome,
            'endereco' => $endereco,
        ];
    }

    private function extrairItens(SimpleXMLElement $infNFe): array
    {
        $itens = [];

        foreach ($infNFe->det as $det) {
            $prod = $det->prod;

            $ean = (string) $prod->cEAN;
            if ($ean === '' || strtoupper($ean) === 'SEM GTIN') {
                $ean = null;
            }

            $itens[] = [
                'ean' => $ean,
                'nome' => (string) $prod->xProd,
                'quantidade' => (float) $prod->qCom,
                'valor_unitario' => (float) $prod->vUnCom,
                'valor_total' => (float) $prod->vProd,
            ];
        }

        return $itens;
    }

    private function extrairChaveAcesso(SimpleXMLElement $infNFe): string
    {
        $attrs = $infNFe->attributes();
        $id = (string) $attrs['Id'];

        return str_replace('NFe', '', $id);
    }
}
