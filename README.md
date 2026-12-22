# Gestão Financeira Pessoal

Projeto final de curso para registrar receitas e despesas em reais, organizar lançamentos por categoria e acompanhar o saldo mensal de cada usuário.

**Etapa 01 · Configuração da API.** O backend Laravel já responde a requisições, emite o cookie de proteção CSRF e protege a consulta do usuário. Cadastro, login, dados financeiros e interface React fazem parte das próximas etapas.

## Arquitetura

O repositório terá duas aplicações independentes. A API fica em `backend/`. A interface será criada em `frontend/` com React 19, TypeScript e Vite. A SPA usará cookies de sessão do Sanctum e enviará requisições relativas para `/api` e `/sanctum` pelo proxy do Vite.

```text
Navegador → React + Vite (localhost:5173, planejado)
                      ↓ /api e /sanctum
            Laravel 12 (localhost:8000) → SQLite
```

No backend, `routes/api.php` define as rotas da aplicação, `bootstrap/app.php` configura o Sanctum e os erros em JSON, e `app/Http/Resources/` seleciona os campos públicos das respostas. As migrations ficam em `database/migrations/`.

## Como executar

Use PHP 8.3 ou 8.4, Composer 2 e as extensões do Laravel, incluindo PDO SQLite, SQLite3, mbstring, XML e OpenSSL. O projeto tem PHP 8.3 como alvo mínimo. A configuração inicial foi validada com PHP 8.4 no Windows. O backend dispensa Node e npm.

### Primeira instalação

Execute no PowerShell a partir da raiz de um clone novo.

```powershell
Set-Location backend
composer setup
if (Select-String -LiteralPath .env -Pattern '^APP_KEY=$' -Quiet) {
    php artisan key:generate
}
php artisan migrate
```

O `composer setup` instala as versões do `composer.lock` e cria `.env` e `database/database.sqlite` apenas se estiverem ausentes. A geração da chave e as migrations são passos explícitos. Se já houver uma instalação, preserve a chave e confira o banco selecionado antes de aplicar migrations.

O `.env.example` contém os valores de desenvolvimento. Mantenha o `.env` local, o SQLite e as credenciais fora do Git. Use `APP_DEBUG=true` somente em desenvolvimento.

### Iniciar o servidor

Na pasta `backend/`, execute `composer dev` e abra [http://localhost:8000/up](http://localhost:8000/up). A página de saúde deve exibir **Application up**. A raiz `/` retorna `404` porque a interface ficará na SPA.

O comando equivale a `php artisan serve --host=127.0.0.1 --port=8000 --no-reload`. No Windows com Herd, a recarga automática do Artisan pode filtrar a variável `SystemRoot` e provocar `Failed to listen` mesmo com a porta livre. Após alterar o `.env`, encerre o servidor com Ctrl+C e inicie-o novamente. Use `localhost` de forma consistente no navegador para manter o mesmo domínio dos cookies.

## Rotas disponíveis

| Método e caminho | Resultado esperado |
| --- | --- |
| `GET /up` | `200` com a página de saúde do Laravel |
| `GET /sanctum/csrf-cookie` | `204` com os cookies de sessão e de proteção CSRF |
| `GET /api/user` | `401` em JSON para visitantes, inclusive sem o cabeçalho `Accept`. Com sessão autenticada, `200` com `data.id`, `data.name` e `data.email` |

O teste da resposta autenticada usa um usuário fictício com sessão simulada. A verificação completa de cadastro, login, logout e proteção CSRF no navegador depende das etapas de autenticação e da SPA.

## Verificações

Execute em `backend/`. Os testes funcionam com o servidor HTTP desligado.

```powershell
composer validate --strict
composer check-platform-reqs
composer audit --locked
php artisan route:list
php artisan test
.\vendor\bin\pint.bat --test
```

Em Linux ou macOS, execute `./vendor/bin/pint --test` para conferir a formatação. O Pest usa o ambiente `testing` e SQLite em memória. A classe base interrompe os testes de integração se detectar outra configuração de banco.

## Próximas etapas

1. Modelar categorias e transações, com valores em centavos inteiros, datas de ocorrência e dez categorias iniciais por usuário.
2. Implementar cadastro e autenticação por sessão, permissões, operações de categorias e transações e resumo mensal.
3. Criar a SPA com formulários, filtros, gráficos e painel mensal.
4. Completar os testes de ponta a ponta, dados fictícios de demonstração, integração contínua e documentação.

Cada etapa usa uma branch curta e um pull request para `main`. Antes de enviar alterações, revise os arquivos incluídos, as migrations, os testes e os lockfiles.
