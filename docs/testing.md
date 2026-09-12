# Testes

<!-- specsfy:documentator:start -->
## Resumo

- Arquivos de teste: 28.
- Runner: não identificado.
- Scripts: build: vite build; dev: comando composto; setup: comando composto; test: comando composto; post-autoload-dump: comando composto; post-update-cmd: comando composto; post-root-package-install: comando composto; post-create-project-cmd: comando composto; pre-package-uninstall: comando composto.

| Arquivo |
| --- |
| tests/Feature/AlertaServiceTest.php |
| tests/Feature/AuthApiTest.php |
| tests/Feature/CategoriaTest.php |
| tests/Feature/CompraApiTest.php |
| tests/Feature/CompraDeleteImportDataTest.php |
| tests/Feature/DashboardServiceTest.php |
| tests/Feature/ExampleTest.php |
| tests/Feature/FaturaServiceTest.php |
| tests/Feature/LimitePessoalServiceTest.php |
| tests/Feature/Nfce/CompraServiceTest.php |
| tests/Feature/Nfce/ConfirmarCompraServiceTest.php |
| tests/Feature/Nfce/FetchNfceXmlJobTest.php |
| tests/Feature/Nfce/FinalizarCompraServiceTest.php |
| tests/Feature/Nfce/ImportarNfceWizardTest.php |
| tests/Feature/Nfce/NfceImportIntegrationTest.php |
| tests/Feature/Nfce/NfceParserServiceTest.php |
| tests/Feature/Produtos/BuscarImagemProdutoJobTest.php |
| tests/Feature/Produtos/NormalizarImagemProdutosMigrationTest.php |
| tests/Feature/Produtos/ProdutoImagemSchemaTest.php |
| tests/Feature/Produtos/ProdutoImagemServiceTest.php |
| tests/Feature/Produtos/ProdutoResourceImagemTest.php |
| tests/Feature/ProjecaoServiceTest.php |
| tests/Feature/SaldoDisponivelServiceTest.php |
| tests/Feature/TransacaoTest.php |
| tests/TestCase.php |
| tests/Unit/CriarTransacaoActionTest.php |
| tests/Unit/ExampleTest.php |
| tests/Unit/NfceImportLoggerTest.php |
<!-- specsfy:documentator:end -->

## Notas do projeto

- Os testes existentes são PHPUnit (classes `Tests\TestCase`) e rodam via
  `composer test` (`@php artisan test`). Os testes derivados de specs passarão a
  usar Pest (`pestphp/pest`), conforme decisão registrada em
  `.specsfy/RULES.md` e `.specsfy/USER-PROFILE.md`.
