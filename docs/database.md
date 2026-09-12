# Banco de dados

<!-- specsfy:documentator:start -->
## Fontes de persistência

| Arquivo |
| --- |
| database/migrations/0001_01_01_000000_create_users_table.php |
| database/migrations/0001_01_01_000001_create_cache_table.php |
| database/migrations/0001_01_01_000002_create_jobs_table.php |
| database/migrations/2026_07_17_225202_create_personal_access_tokens_table.php |
| database/migrations/2026_07_17_225258_create_contas_table.php |
| database/migrations/2026_07_17_225304_create_cartoes_credito_table.php |
| database/migrations/2026_07_17_225305_create_categorias_table.php |
| database/migrations/2026_07_17_225306_create_transacoes_table.php |
| database/migrations/2026_07_17_225307_create_parcelas_table.php |
| database/migrations/2026_07_17_225308_create_limites_mensais_table.php |
| database/migrations/2026_07_17_225309_create_limites_categoria_table.php |
| database/migrations/2026_07_17_225310_create_orcamentos_table.php |
| database/migrations/2026_07_17_225311_create_alertas_table.php |
| database/migrations/2026_07_18_012148_create_familias_table.php |
| database/migrations/2026_07_18_012149_add_family_fields_to_users_table.php |
| database/migrations/2026_07_18_012150_add_family_fields_to_contas_table.php |
| database/migrations/2026_07_18_012151_add_family_fields_to_cartoes_credito_table.php |
| database/migrations/2026_07_18_012152_add_family_fields_to_transacoes_table.php |
| database/migrations/2026_07_18_012153_add_grupo_to_categorias_table.php |
| database/migrations/2026_07_18_015815_create_bandeiras_table.php |
| database/migrations/2026_07_18_015816_add_vencimento_to_cartoes_credito.php |
| database/migrations/2026_07_18_015817_add_bandeira_id_to_cartoes_credito.php |
| database/migrations/2026_07_18_015818_create_faturas_table.php |
| database/migrations/2026_07_18_015819_add_forma_pagamento_to_transacoes.php |
| database/migrations/2026_07_18_015820_add_fatura_id_to_transacoes.php |
| database/migrations/2026_07_18_024024_add_parent_id_to_categorias.php |
| database/migrations/2026_07_18_030000_add_protegida_and_ordem_to_categorias.php |
| database/migrations/2026_07_18_040000_add_cor_to_categorias.php |
| database/migrations/2026_07_18_050000_create_tipos_categoria_table.php |
| database/migrations/2026_07_18_060000_add_tipo_categoria_id_to_categorias_table.php |
| database/migrations/2026_07_18_070000_create_tipos_conta_table.php |
| database/migrations/2026_07_18_080000_remove_tipo_from_contas_and_cartoes_credito.php |
| database/migrations/2026_07_18_090000_add_permite_agrupamento_to_tipos_conta.php |
| database/migrations/2026_07_18_091000_remove_familia_and_add_user_pivots.php |
| database/migrations/2026_07_28_150303_create_categorias_produto_table.php |
| database/migrations/2026_07_28_150304_create_produtos_table.php |
| database/migrations/2026_07_28_150305_create_estabelecimentos_table.php |
| database/migrations/2026_07_28_150306_create_compras_table.php |
| database/migrations/2026_07_28_150307_create_compra_itens_table.php |
| database/migrations/2026_07_28_150308_create_regras_categorizacao_table.php |
| database/migrations/2026_07_28_150309_create_nfce_previews_table.php |
| database/migrations/2026_07_28_194149_add_sistema_ativo_to_categorias_produto_table.php |
| database/migrations/2026_07_28_202817_make_nfce_previews_columns_nullable.php |
| database/migrations/2026_07_29_123100_add_forma_pagamento_to_nfce_previews.php |
| database/migrations/2026_07_29_130000_add_campos_to_compras_table.php |
| database/migrations/2026_07_29_130001_add_campos_to_estabelecimentos_table.php |
| database/migrations/2026_07_29_130002_add_campos_to_produtos_table.php |
| database/migrations/2026_07_29_130003_add_conta_id_remove_campos_to_compras_table.php |
| database/migrations/2026_07_29_181121_create_nfce_import_logs_table.php |
| database/migrations/2026_09_12_011213_add_imagem_to_produtos_table.php |
| database/migrations/2026_09_13_000000_normalizar_imagem_produtos_para_url_relativa.php |
| tests/Feature/Produtos/NormalizarImagemProdutosMigrationTest.php |
| Nenhuma estrutura confirmada além das fontes listadas. |

```mermaid
erDiagram
  ENTITY { string id }
```
<!-- specsfy:documentator:end -->
