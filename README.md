# php-etl-pipeline

Pipeline de ETL em streaming, em PHP 8.3 puro: lê um CSV de pedidos com dados sujos, limpa, valida com motivo de rejeição, remove duplicatas e agrega a receita por região.

## Etapas

| Etapa | Classe | O que faz |
|---|---|---|
| Extração | `CsvExtractor` | Lê o CSV com um generator, linha a linha, guardando o número da linha de origem |
| Limpeza | `Cleaner` | Normaliza texto e datas (`AAAA-MM-DD` ou `DD/MM/AAAA`). Valores impossíveis viram `null` |
| Validação | `Validator` | Regras de negócio, cada uma com um motivo (`preco_invalido`, `data_invalida`, ...) |
| Deduplicação | `Pipeline` | Mantém o primeiro registro de cada `id` |
| Transformação | `Pipeline` | `receita = qtd × preço`, agregada por região |
| Carga | `bin/run.php` | Grava `out/pedidos_limpos.csv` e `out/rejeitados.csv` (com linha e motivo) |

## Rodando

```
php bin/generate-data.php 5000 18 42   # linhas, % de sujeira, semente
php bin/run.php
```

Saída com os dados gerados acima:

```
Extraídos: 5432
Carregados: 4386
Rejeitados: 673
Duplicados: 373

Motivos de rejeição:
  regiao_desconhecida    180
  data_invalida          177
  quantidade_invalida    160
  preco_invalido         156

Receita por região:
  Centro-Oeste   R$ 3.588.424,00
  ...
```

## Decisões de projeto

- **Streaming**: a memória não cresce com o tamanho do arquivo. Só o conjunto de `id`s já vistos é mantido, para deduplicar.
- **Nada é descartado em silêncio**: todo registro rejeitado ou duplicado sai em `rejeitados.csv` com a linha original e o motivo, o que permite auditar e corrigir a origem.
- **Limpeza separada de validação**: o `Cleaner` não decide o que é válido, só padroniza. As regras ficam no `Validator`, fáceis de ler e testar.
- **Saída por callbacks**: o `Pipeline` não sabe onde gravar. Trocar CSV por banco de dados é trocar o callback.

## Limites conhecidos

A deduplicação mantém os ids em memória. Para bilhões de linhas, o passo seguinte seria deduplicar no banco (por exemplo `INSERT ... ON CONFLICT DO NOTHING` no PostgreSQL) ou por partições. Não está implementado.

## Testes

```
php tests/run.php
```

10 testes cobrindo limpeza, cada regra de validação, contagens do pipeline, agregação de receita e leitura do CSV.
