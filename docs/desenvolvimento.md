# Desenvolvimento e validação

[Projeto e instalação](../README.md) · [Arquitetura](arquitetura.md) · [API](api.md)

## Ambiente local

- O [script de instalação](../backend/composer.json) usa o lockfile do Composer e cria os arquivos locais ausentes. Preserve a chave de uma instalação existente. Confira a conexão em `backend/.env` antes de executar `php artisan migrate` ou o [DemoSeeder](../backend/database/seeders/DemoSeeder.php).
- Use o [arquivo de exemplo](../backend/.env.example) como referência. Mantenha credenciais, `.env` e bancos locais fora do Git. Reserve `APP_DEBUG=true` para desenvolvimento. Após alterar o ambiente, interrompa o servidor com Ctrl+C e inicie-o novamente.
- Para configurar o calendário, adicione `APP_TIMEZONE=America/Sao_Paulo` ao ambiente do backend ou escolha outro identificador IANA compatível. A API inclui o fuso na resposta de sessão.

## Diagnóstico rápido

| Sintoma | O que verificar |
| --- | --- |
| A raiz da porta 8000 retorna 404 | Abra [a interface](http://localhost:5173) e verifique [a saúde da API](http://localhost:8000/up). |
| O login perde a sessão ou retorna 419 | Use `localhost` de forma consistente no navegador e confira se `SANCTUM_STATEFUL_DOMAINS` inclui a origem da interface com a porta. |
| O Artisan exibe `Failed to listen` no Windows com Herd | Confira a porta 8000 e use `composer dev`. O script usa `--no-reload` para preservar as variáveis do processo, inclusive `SystemRoot`. |
| O Playwright não inicia | Confira as portas 8002 e 5174, o Chromium instalado e a configuração da API. O teste interrompe a inicialização se encontrar configuração Laravel em cache. |
| O Pest não encontra um mecanismo de cobertura | Use `php -m` para conferir o PHP de linha de comando. Os testes comuns funcionam sem Xdebug e PCOV. |

Os exemplos de comandos usam PowerShell. Em outros terminais, use `npm` e `npx` no lugar de `npm.cmd` e `npx.cmd`.

## Verificações do backend

Execute em `backend/`. Os testes funcionam com o servidor HTTP desligado.

```powershell
composer validate --strict
composer check-platform-reqs
composer audit --locked
php artisan route:list
php artisan test
composer analyse
.\vendor\bin\pint.bat --test
```

O comando `composer analyse` executa PHPStan com Larastan no nível 6 para a aplicação, rotas, fábricas e seeders, com PHP 8.3 como alvo.

Em Linux ou macOS, execute `./vendor/bin/pint --test` para conferir a formatação. O Pest usa o ambiente `testing` e SQLite em memória. A classe base interrompe os testes de integração se detectar outra configuração de banco.

## Interface e integração

Em `frontend/`, com as dependências instaladas e o backend configurado, execute os comandos a seguir. O último comando compila a versão de produção e inicia seus próprios servidores nas portas 8002 e 5174.

```powershell
npm.cmd audit
npm.cmd run lint
npm.cmd test
npx.cmd playwright install chromium
npm.cmd run test:e2e
```

O teste de navegador usa um arquivo SQLite temporário e uma senha gerada para a execução. Ele cobre login, filtros após recarregar a página, gráficos, proteção de categorias vinculadas, logout e o fluxo de cadastro e lançamento em uma tela de 390 px. Os testes monetários cobrem formatos brasileiros, centavos, valores negativos e limites.

## Cobertura dos testes

- Em `backend/`, execute `composer coverage` com PCOV ou Xdebug habilitado no PHP de linha de comando. Para Xdebug, defina `XDEBUG_MODE=coverage` no ambiente do terminal. O Pest mede as linhas de `backend/app` e grava o relatório Clover em `backend/coverage/clover.xml`, ignorado pelo Git.
- Em `frontend/`, execute `npm.cmd run coverage` no Windows ou `npm run coverage` nos demais sistemas. O Node apresenta linhas, ramificações e funções dos módulos carregados em `src/lib/*.ts`. Confira a lista de arquivos no relatório, pois módulos sem importação pelos testes não aparecem.
- Os testes do Playwright verificam os fluxos da interface, incluindo a edição e a exclusão de categorias. Os componentes React não entram no percentual dos testes unitários.

Para atualizar as capturas de `docs/images/`, defina `$env:CAPTURE_DOCS='1'` antes de executar os testes de navegador. Remova essa variável da sessão depois com `Remove-Item Env:CAPTURE_DOCS`. Para usar uma instalação local do Microsoft Edge em vez do Chromium do Playwright, defina `$env:BROWSER_CHANNEL='msedge'`.

## Integração contínua

O [workflow do GitHub Actions](../.github/workflows/ci.yml) está configurado para validar pull requests destinados à `main`, alterações nessa branch e execuções manuais. Uma nova atualização no mesmo pull request cancela a validação anterior. O fluxo usa PHP 8.3 e Node.js 22 e não realiza deploy.

- **Backend** — verifica o Composer e as dependências do lockfile, executa Pint e Larastan e mede a cobertura com Pest e Xdebug em SQLite em memória.
- **Frontend** — audita as dependências, instala com `npm ci`, executa ESLint e mede a cobertura dos testes unitários. O Playwright compila a interface com TypeScript e Vite e testa os fluxos no Chromium com um banco temporário.

Os percentuais de cobertura aparecem nos logs, sem limite mínimo obrigatório. Falhas nos comandos de auditoria, análise, compilação ou testes interrompem a validação. As ações externas estão fixadas por hash de commit.
