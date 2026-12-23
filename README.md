# Gestão Financeira Pessoal

Registre receitas e despesas em reais, acompanhe o saldo de cada mês e veja quais categorias concentram os gastos. Cada pessoa tem sua própria conta, com categorias e lançamentos separados.

**Laravel 12 · PHP 8.3+ · SQLite · React 19 · TypeScript · Vite**

[Executar localmente](#executar-localmente) · [Arquitetura](docs/arquitetura.md) · [API](docs/api.md) · [Testes e integração contínua](docs/desenvolvimento.md)

![Painel da conta fictícia com receitas, despesas, saldo e gráficos](docs/images/painel.jpg)

[Login](docs/images/login.jpg) · [Transações](docs/images/transacoes.jpg) · [Categorias](docs/images/categorias.jpg) · [Versão móvel](docs/images/celular.jpg)

## O que dá para fazer

- **Visão geral** — confira receitas, despesas, saldo e os cinco lançamentos mais recentes do mês selecionado. O gráfico de barras mantém os seis meses até o mês atual para facilitar a comparação.
- **Transações** — cadastre, edite ou exclua um lançamento. Combine filtros de mês, tipo, categoria e descrição. A URL preserva a busca e a página ao recarregar.
- **Categorias** — personalize nomes e cores. Para preservar o histórico, o sistema impede a exclusão ou a troca de tipo de uma categoria em uso.

O saldo representa a diferença entre receitas e despesas daquele mês. Não inclui o saldo anterior. Os lançamentos são manuais e o projeto trabalha apenas com reais.

## Executar localmente

Use PHP 8.3 ou 8.4 com PDO SQLite, SQLite3, mbstring, XML e OpenSSL, Composer 2 e Node.js 22 a partir da versão 22.12, com npm. Abra dois terminais na raiz de uma cópia nova do repositório.

### 1. API

```sh
cd backend
composer setup
php artisan key:generate
php artisan migrate
composer dev
```

O comando `composer setup` instala as dependências e cria `.env` e `database/database.sqlite` se estiverem ausentes. **Gere a chave apenas na primeira instalação, com `APP_KEY` vazio.** Se já tiver dados, confira o banco configurado antes de aplicar migrations. Nas próximas execuções, basta iniciar a API com `composer dev` em `backend/`.

Confira a [saúde da API](http://localhost:8000/up). A página inicial da aplicação fica na porta 5173.

### 2. Interface

```sh
cd frontend
npm ci
npm run dev
```

No PowerShell, use `npm.cmd` no lugar de `npm` se a execução de scripts estiver bloqueada. Abra [localhost:5173](http://localhost:5173) e selecione **Criar conta** para começar com o painel vazio e dez categorias iniciais.

### Explorar com dados fictícios

Em uma instalação de demonstração, após as migrations, execute o comando abaixo em `backend/`. Se a API já estiver rodando, use outro terminal.

```sh
php artisan db:seed --class=DemoSeeder
```

Defina uma senha de teste no terminal e entre com `demo@example.test`. A conta tem 66 lançamentos distribuídos por seis meses. O comando só funciona em ambiente local ou de testes e preserva a conta se ela já existir.

Para conferir os cálculos em uma demonstração recém-criada, escolha **Nova transação** e lance uma despesa de **R$ 42,90** em Alimentação com a data de hoje. Volte a **Visão geral** e compare os valores.

| Mês atual | Receitas | Despesas | Saldo |
| --- | ---: | ---: | ---: |
| Antes | R$ 6.550,00 | R$ 3.512,00 | R$ 3.038,00 |
| Depois | R$ 6.550,00 | R$ 3.554,90 | R$ 2.995,10 |

## Por onde começar a ler o código

| Pergunta | Implementação | Testes |
| --- | --- | --- |
| Como o valor digitado vira centavos? | [Conversão monetária](frontend/src/lib/money.ts) | [Valores e limites](frontend/tests/money.test.mjs) |
| Como a API protege os lançamentos de cada conta? | [Política de acesso](backend/app/Policies/TransactionPolicy.php) | [Permissões e validação](backend/tests/Feature/TransactionApiTest.php) |
| Como o painel calcula os totais de todas as páginas? | [Resumo mensal](backend/app/Services/SummaryService.php) | [Totais e virada de ano](backend/tests/Feature/SummaryApiTest.php) |
| O que acontece ao trocar de conta em outra aba? | [Sessão no navegador](frontend/src/auth/useAuth.ts) | [Sessão e reconexão](frontend/tests/session.spec.ts) |

Veja também o [modelo de dados](docs/arquitetura.md), os [exemplos de requisições e respostas](docs/api.md) e o [guia para reproduzir as verificações](docs/desenvolvimento.md).

## Sobre o projeto

Projeto final do CS50x, desenvolvido para estudo e uso local. Gustavo Nunes Wawrick definiu a ideia, as tecnologias, a arquitetura, a identidade visual e a sequência de implementação. O OpenAI Codex gerou e revisou parte substancial do código, dos testes e da documentação. As capturas usam dados fictícios.
