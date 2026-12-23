# Arquitetura e decisões técnicas

[Projeto](../README.md) · [API](api.md) · [Desenvolvimento](desenvolvimento.md)

A interface React e a API Laravel ficam no mesmo repositório e têm dependências próprias. Em desenvolvimento, o navegador conversa com o Vite em `localhost:5173`. O [proxy do Vite](../frontend/vite.config.ts) encaminha os caminhos `/api` e `/sanctum` para o Laravel em `127.0.0.1:8000`. O SQLite permite executar a aplicação localmente sem manter um servidor de banco separado.

## Caminho de uma despesa

1. O [formulário](../frontend/src/pages/TransactionForm.tsx) recebe `42,90`. A [conversão](../frontend/src/lib/money.ts) separa os dígitos e envia `4290` centavos inteiros. O tipo `expense` determina o sinal no saldo.
2. O [cliente HTTP](../frontend/src/lib/api.ts) envia os cookies da sessão e o cabeçalho de proteção CSRF. O [Sanctum](../backend/routes/api.php) identifica a conta. Nas operações sobre registros existentes, as políticas verificam a propriedade antes da alteração.
3. A [validação](../backend/app/Http/Requests/TransactionRequest.php) exige que a categoria pertença à conta e seja de despesa. O [controlador](../backend/app/Http/Controllers/Api/TransactionController.php) cria o lançamento pela relação do usuário autenticado.
4. O [recurso de resposta](../backend/app/Http/Resources/TransactionResource.php) devolve os dados do lançamento e um resumo da categoria. A [camada de consultas](../frontend/src/hooks/finance.ts) invalida a lista e o resumo no TanStack Query para que os valores sejam atualizados.

## Modelo financeiro

```mermaid
erDiagram
    USERS ||--o{ CATEGORIES : possui
    USERS ||--o{ TRANSACTIONS : registra
    CATEGORIES ||--o{ TRANSACTIONS : classifica
    USERS {
        int id PK
        string name
        string email UK
    }
    CATEGORIES {
        int id PK
        int user_id FK
        string type
        string name
        string color
    }
    TRANSACTIONS {
        int id PK
        int user_id FK
        int category_id FK
        string type
        int amount_cents
        string description
        date occurred_on
    }
```

O diagrama mostra os campos relevantes para o domínio. A [migração de categorias](../backend/database/migrations/2026_12_22_000001_create_categories_table.php) exige nomes únicos por conta e tipo. Isso permite, por exemplo, usar “Outros” tanto para receitas quanto para despesas. A [criação da conta](../backend/app/Http/Controllers/Api/AuthController.php) também cria [sete categorias de despesas e três de receitas](../backend/app/Actions/CreateDefaultCategories.php) na mesma transação de banco.

A [migração de lançamentos](../backend/database/migrations/2026_12_22_000002_create_transactions_table.php) vincula a combinação `(category_id, user_id, type)` a `(id, user_id, type)` em categorias. Assim, o banco também confere a conta e o tipo mesmo se a categoria mudar após a validação. A classe [FinancialWrite](../backend/app/Services/FinancialWrite.php) converte conflitos conhecidos do SQLite em erros de campo e deixa outras falhas seguirem para o tratamento de exceções.

## Datas, filtros e saldo

- `occurred_on` representa um dia de calendário. A sessão informa o fuso configurado por `APP_TIMEZONE`, com padrão `America/Sao_Paulo`. A [interface](../frontend/src/lib/calendar.ts) usa esse fuso para determinar o dia atual.
- A [lista](../frontend/src/pages/Transactions.tsx) guarda filtros na URL, remove categorias incompatíveis e ajusta páginas que deixaram de existir. O servidor retorna até 20 itens por página. O painel exibe os cinco primeiros do mês.
- O [serviço de resumo](../backend/app/Services/SummaryService.php) agrega os lançamentos no SQLite. Uma consulta calcula os totais por mês e tipo e outra agrupa as despesas por categoria. Ambas leem a mesma transação de banco. A lista paginada é uma requisição independente.
- Se o mês selecionado estiver fora dos seis mais recentes, os cartões e as despesas por categoria ainda mostram o mês selecionado. A série de barras termina no mês atual e preenche com zero os meses sem movimento.

## Sessão e perda de conexão

O [controle de sessão](../frontend/src/auth/useAuth.ts) consulta a API ao recuperar foco ou conexão. Navegadores com `BroadcastChannel` avisam as outras abas sobre mudanças de sessão, sem enviar dados pessoais. O [componente raiz](../frontend/src/App.tsx) remove consultas de outras contas e recria a área autenticada quando muda o usuário.

O formulário mantém os campos em memória durante falhas temporárias de atualização. Recarregar a página ou encerrar a sessão descarta o rascunho. O cliente não repete gravações automaticamente. Se a conexão cair após o envio, confira a lista antes de tentar novamente, pois o servidor pode já ter concluído a operação.
