# API de Gestão Financeira Pessoal

[Projeto](../README.md) · [Arquitetura](arquitetura.md) · [Desenvolvimento](desenvolvimento.md)

## Sessão e autenticação

Na interface local, use caminhos relativos à origem `http://localhost:5173`. O [proxy](../frontend/vite.config.ts) encaminha as chamadas ao Laravel. Envie `Accept: application/json` e, quando houver corpo JSON, `Content-Type: application/json`. As [rotas da API](../backend/routes/api.php) usam a sessão do navegador.

| Método e caminho | Resultado esperado |
| --- | --- |
| `GET /up` | `200` com a página de saúde do Laravel |
| `GET /sanctum/csrf-cookie` | `204` com os cookies de sessão e de proteção CSRF |
| `GET /api/user` | `401` em JSON para visitantes, inclusive sem o cabeçalho `Accept`. Com sessão autenticada, `200` com `data.id`, `data.name`, `data.email` e `data.timezone` (fuso do aplicativo, também no cadastro e login) |
| `POST /api/register` | Recebe `name`, `email`, `password` (mínimo de oito caracteres e máximo de 72 bytes) e `password_confirmation`. Retorna `201` com o usuário em `data` e inicia a sessão |
| `POST /api/login` | Recebe `email` e `password`. Retorna `200` com o usuário em `data` |
| `POST /api/logout` | Encerra a sessão e retorna `204` |

Antes do cadastro ou login, a SPA deve chamar `GET /sanctum/csrf-cookie`. Use a origem configurada em `SANCTUM_STATEFUL_DOMAINS`, mantenha os cookies e envie o valor decodificado do cookie `XSRF-TOKEN` no cabeçalho `X-XSRF-TOKEN` a cada POST. Erros de sessão ou CSRF podem retornar `419`. Dados inválidos retornam `422` com erros por campo. Cadastro e login compartilham o limite de dez requisições por minuto por IP (`429`).

## Categorias

Todas as rotas exigem autenticação. Envie o cabeçalho de proteção CSRF também nas alterações e exclusões. Cada categoria contém `id`, `name`, `type` e `color`. A chave `data` contém uma lista ou um objeto, conforme a operação.

| Rota | Resultado |
| --- | --- |
| `GET /api/categories` | Lista em ordem alfabética. Aceita `?type=income` ou `?type=expense` |
| `POST /api/categories` | Cria categoria e retorna `201` |
| `GET /api/categories/{id}` | Consulta uma categoria |
| `PUT /api/categories/{id}` | Atualiza uma categoria |
| `DELETE /api/categories/{id}` | Exclui uma categoria sem transações e retorna `204` |

Na criação e na edição, envie nome de até 50 caracteres, tipo e cor hexadecimal no formato `#RRGGBB`. O nome deve ser único por usuário e tipo. A API retorna `403` para categorias alheias, `404` para IDs inexistentes e `422` para dados inválidos ou operações bloqueadas por transações existentes.

## Transações

As operações exigem sessão autenticada e usam a mesma proteção CSRF das categorias. Cada transação retorna a categoria com `id`, `name` e `color`.

| Rota | Resultado |
| --- | --- |
| `GET /api/transactions` | Lista paginada com `data`, `links` e `meta` |
| `POST /api/transactions` | Cria um lançamento e retorna `201` |
| `GET /api/transactions/{id}` | Consulta um lançamento |
| `PUT /api/transactions/{id}` | Atualiza o lançamento completo |
| `DELETE /api/transactions/{id}` | Exclui o lançamento e retorna `204` |

Exemplo de corpo JSON para criar ou editar uma despesa de R$ 42,90. Substitua o identificador pelo de uma categoria de despesa do usuário.

```json
{
  "type": "expense",
  "category_id": 3,
  "amount_cents": 4290,
  "description": "Mercado",
  "occurred_on": "2026-12-02"
}
```

A API responde com `201` na criação e `200` na atualização. O exemplo usa IDs e uma categoria fictícios. Consulte `GET /api/categories?type=expense` para escolher a categoria real da conta.

```json
{
  "data": {
    "id": 17,
    "type": "expense",
    "amount_cents": 4290,
    "description": "Mercado",
    "occurred_on": "2026-12-02",
    "category": { "id": 3, "name": "Alimentação", "color": "#C2410C" }
  }
}
```

Os campos `category_id` e `amount_cents` exigem números inteiros em JSON. O servidor determina o proprietário pela sessão. Envie o valor como inteiro entre 1 e 100.000.000 centavos e a descrição com até 120 caracteres. A data pode estar até um ano no futuro. O mês atual e o limite de data seguem `America/Sao_Paulo` por padrão, configurável por `APP_TIMEZONE`.

A consulta `GET /api/transactions?month=2026-12&type=expense&category_id=3&q=Mercado&page=1` combina filtros opcionais. O mês ausente ou vazio usa o mês atual. A busca é literal na descrição. Cada página traz até 20 lançamentos em ordem decrescente de data e, em caso de empate, de identificador. Filtros inválidos retornam `422`.

Se outra requisição ocupar o nome de uma categoria, vinculá-la a um lançamento ou alterar sua disponibilidade após a validação, a API responde com `422` e identifica o campo em conflito (`name`, `type`, `category` ou `category_id`). Atualize os dados antes de tentar novamente.

## Resumo mensal

No SQLite, os totais, a série mensal e a distribuição das despesas por categoria são lidos na mesma transação. Assim, uma gravação simultânea não altera apenas parte da resposta.

`GET /api/summary?month=2026-12` exige sessão autenticada. O parâmetro `month` usa o formato `AAAA-MM`. Se estiver ausente ou vazio, a API usa o mês atual. Valores inválidos retornam `422`.

A resposta contém os campos abaixo diretamente na raiz do JSON, sem a chave `data`. Os totais são inteiros em centavos e incluem todas as transações do período.

| Campo | Significado |
| --- | --- |
| `month` | Mês consultado |
| `income_cents`, `expense_cents` | Receitas e despesas do mês consultado |
| `balance_cents` | Receitas menos despesas, inclusive quando o saldo é negativo |
| `expenses_by_category` | Lista com `category_id`, `name`, `color` e `total_cents`, do maior gasto para o menor. Vazia quando o mês não tem despesas |
| `last_6_months` | Seis objetos com `month`, `income_cents` e `expense_cents`, em ordem cronológica. A série sempre termina no mês atual e inclui zeros nos meses sem lançamentos |

## Erros e recuperação

| HTTP | Significado | Ação do cliente |
| --- | --- | --- |
| `401` | Sessão ausente ou encerrada | Voltar ao login. |
| `403` | A conta não tem acesso ao registro | Voltar à lista da conta ativa. |
| `404` | Recurso inexistente | Atualizar a lista antes de tentar editar. |
| `419` | Sessão da SPA ou proteção CSRF inválida | Verificar a sessão e renovar o cookie antes de uma nova tentativa manual. |
| `422` | Validação ou conflito de dados | Exibir os erros do campo em `errors`. |
| `429` | Limite de tentativas atingido | Aguardar o intervalo informado por `Retry-After`. |

Exemplo de resposta `422` ao tentar excluir uma categoria que possui lançamentos.

```json
{
  "message": "Não é possível excluir uma categoria com transações.",
  "errors": {
    "category": ["Não é possível excluir uma categoria com transações."]
  }
}
```

Quando uma gravação fica sem resposta, consulte a lista antes de reenviar. Um novo `POST` de transação pode criar outro lançamento.
