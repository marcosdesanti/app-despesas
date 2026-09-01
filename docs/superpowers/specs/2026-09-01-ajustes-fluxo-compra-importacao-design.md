# Ajustes no fluxo de Compra e Importação NFC-e

**Data:** 01/09/2026
**Status:** Aprovado

Baseado em: pedido do usuário com três correções no fluxo de compras/importação NFC-e.

---

## 1. Objetivo

Três correções no painel Filament relativas a compras e importação de NFC-e:

1. **Pedido 1** — ao salvar a edição de uma compra, voltar para a listagem de compras (hoje volta ao registro editado).
2. **Pedido 2** — ao excluir uma compra originada de importação, remover também a importação correspondente (`nfce_preview`) e os logs de importação concluídos, mantendo **apenas os logs de erro**.
3. **Pedido 3** — permitir ler o QR code da NFC-e com a câmera do navegador (ex.: Android), preenchendo automaticamente o campo "Link da NFC-e" sem disparar a importação automaticamente.

Fora do escopo: transformar o app em PWA, importação automática ao ler o QR, e alterações nos resources `NfceImportLogResource`/`NfcePreviewResource`.

---

## 2. Pedido 1 — Retorno à listagem após salvar a edição

### Arquitetura

`EditCompra` estende `Filament\Resources\Pages\EditRecord`. O comportamento padrão do `EditRecord` é redirecionar de volta ao registro editado após salvar. Sobrescrever o gancho canônico `getRedirectUrl()` para apontar à listagem.

### Implementação

`app/Filament/Resources/CompraResource/Pages/EditCompra.php`:

```php
protected function getRedirectUrl(): string
{
    return \App\Filament\Resources\CompraResource::getUrl('index');
}
```

### Efeitos e limites

- Ao salvar qualquer edição de compra, o Filament redireciona para `CompraResource::getUrl('index')`.
- Não afeta `CreateCompra` (já vai à listagem por padrão do `CreateRecord`).
- A importação (`ImportarNfce::finalizar()`) continua redirecionando ao edit da compra recém-criada; ao salvar esse edit, volta à listagem — fluxo coerente.

---

## 3. Pedido 2 — Remover importação órfã ao excluir a compra

### Contexto atual

Não há relação formal (FK) entre `Compra`, `NfcePreview` e `NfceImportLog`. O vínculo é indireto:

- `Compra.chave_acesso_nfce` == `NfcePreview.chave_acesso` (chave de 44 dígitos).
- `NfceImportLog.token` == `NfcePreview.token` (UUID).

O `DeleteAction` customizado em `CompraResource::table()` já exclui compra, itens, transação e parcelas, mas **não** propaga para `NfcePreview` nem `NfceImportLog` — deixando a importação órfã na listagem "Importações".

### Comportamento desejado

Ao excluir uma compra que possui `chave_acesso_nfce`:

1. Excluir todos os `NfcePreview` com essa chave (usados, concluídos, pendentes — toda a chave).
2. Excluir os `nfce_import_logs` cujo `token` pertence aos previews excluídos **e `status ≠ 'error'`** (preserva somente logs de erro, como histórico/diagnóstico).
3. Manter a exclusão atual de transação, parcelas, itens e compra.

Compra manual (sem `chave_acesso_nfce`) não propaga nada.

### Organização para testabilidade

A lógica de propagação será isolada em um método testável em vez de ficar embutida na closure do `DeleteAction`. Um método estático no `CompraResource` (ex.: `deleteRelatedImportData(Compra $compra)`) encapsula:

```php
if (!$compra->chave_acesso_nfce) {
    return; // compra manual: nada a propagar
}
$tokens = NfcePreview::where('chave_acesso', $compra->chave_acesso_nfce)->pluck('token');
NfcePreview::where('chave_acesso', $compra->chave_acesso_nfce)->delete();
NfceImportLog::whereIn('token', $tokens)->where('status', '!=', 'error')->delete();
```

Esse método é chamado dentro da transação de exclusão tanto pela ação de linha (`DeleteAction`) quanto pela ação em lote (`DeleteBulkAction`), garantindo comportamento consistente ao excluir uma ou várias compras.

### Múltiplas importações da mesma chave

A re-importação cria vários previews para a mesma chave (ex.: ids 11–15 no banco atual). A exclusão por chave remove **todos** — comportamento desejado ao apagar a compra.

---

## 4. Pedido 3 — Leitura de QR code na importação NFC-e

### Arquitetura

O QR code da NFC-e contém a URL completa (formato `...?p=<chave>|...`), que é exatamente o que o campo "Link da NFC-e" espera e que `ImportarNfce::submit()` já sabe extrair a chave. Portanto, a leitura precisa apenas **preencher o campo** com o texto decodificado — sem mudança no backend de extração.

A câmera é acessada via `navigator.mediaDevices.getUserMedia` (navegador), e a decodificação é feita por uma biblioteca JS. Não é necessário PWA; `getUserMedia` funciona em site comum.

### Implementação

1. **Dependência** (`package.json`): adicionar `html5-qrcode`.
2. **Módulo JS** (`resources/js/nfce-qr-scanner.js`): expõe função que, ao clicar em "Ler QR code", inicia o scanner (`html5-qrcode`), abre a câmera em overlay, e ao decodificar a URL preenche o input `wire:model="url"` e fecha a câmera.
3. **Importação no build** (`resources/js/app.js`): importar o módulo para que o Vite o inclua.
4. **Frontend** (`resources/views/filament/pages/importar-nfce.blade.php`): adicionar o botão **"Ler QR code"** junto ao campo "Link da NFC-e".
5. **Conexão Livewire:** o preenchimento do campo dispara atualização do estado Livewire (dispatch/`__livewire` set) para que o valor lido fique disponível no fluxo.

O botão/disparo é feito apenas no navegador; não dispara importação automaticamente.

### Requisito de ambiente

A câmera exige **HTTPS** (além de `localhost`). Em produção ou acesso por IP no Android, será necessário HTTPS — caso contrário o navegador bloqueia `getUserMedia`. Registrar como nota operacional; não faz parte da implementação de código.

### Decisão de biblioteca

Usar `html5-qrcode` em vez de `jsQR`: a primeira encapsula acesso à câmera + decodificação + ciclo de vida (início/parada), reduzindo código próprio e lidando melhor com o fluxo do Android. `jsQR` exigiria gerenciar manualmente o stream de vídeo.

---

## 5. Testes

### Pedido 1

Mudança trivial de redirect. Validação manual: salvar edição → cair na listagem. Sem teste de unidade específico.

### Pedido 2

Testes de Feature (PHPUnit) sobre o comportamento isolado de exclusão propagada:
- Cria compra (chave) + preview + log de sucesso → executar exclusão → verificar que compra, itens, transação, parcelas, preview e log de sucesso foram removidos; **log de erro permanece**.
- Compra sem chave (manual) → exclusão não propaga para preview/log.
- Compra com múltiplos previews da mesma chave → todos removidos (e logs de sucesso correspondentes).
- Exclusão em lote (`DeleteBulkAction`) com várias compras → propagação aplicada a cada compra com chave.

### Pedido 3

Funcionalidade 100% de frontend (câmera/QR) — não coberta por PHPUnit. Validação manual no navegador (desktop `localhost` e Android com HTTPS). A extração da chave a partir da URL já é coberta pelo `submit()` existente.

---

## 6. Decisões e trade-offs

| Pedido | Decisão | Alternativa rejeitada | Motivo |
| --- | --- | --- | --- |
| 2 | Cascade por chave/token no delete da compra | FK + observer/migration | Mínima mudança; não toca no núcleo do fluxo de import onde o preview nasce antes da compra. |
| 2 | Manter só logs de erro | Manter todos os logs / excluir todos | Conforme pedido do usuário, preservando histórico de diagnóstico. |
| 3 | `html5-qrcode` | `jsQR` | Encapsula câmera + decodificação + ciclo de vida. |
| 3 | Somente navegador (sem PWA) | PWA | PWA não facilita a câmera; não é pré-requisito. |

---

## 7. Notas operacionais

- Câmera exige HTTPS em produção. Documentar que o acesso por IP/domínio fora de `localhost` precisa de HTTPS para o QR funcionar no navegador Android.
