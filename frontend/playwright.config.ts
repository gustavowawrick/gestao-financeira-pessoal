import { defineConfig } from '@playwright/test'
import { randomBytes, randomUUID } from 'node:crypto'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { existsSync } from 'node:fs'

if (existsSync('../backend/bootstrap/cache/config.php')) {
  throw new Error('Remova o cache de configuração do Laravel antes do teste isolado.')
}

const api = 'http://127.0.0.1:8002'
const baseURL = 'http://localhost:5174'
process.env.DEMO_PASSWORD ??= randomBytes(18).toString('hex')

export default defineConfig({
  testDir: './tests',
  testMatch: '**/*.spec.ts',
  workers: 1,
  timeout: 45000,
  use: {
    baseURL,
    viewport: { width: 1440, height: 1024 },
    channel: process.env.BROWSER_CHANNEL,
  },
  webServer: [
    {
      cwd: '../backend',
      command: [
        'php -r "touch(getenv(\'DB_DATABASE\'));"',
        'php artisan migrate --no-interaction',
        'php artisan db:seed --class=DemoSeeder --no-interaction',
        'php -S 127.0.0.1:8002 -t public',
      ].join(' && '),
      url: api + '/up',
      env: {
        APP_ENV: 'local',
        APP_DEBUG: 'false',
        APP_URL: api,
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: join(tmpdir(), 'gfp-' + randomUUID() + '.sqlite'),
        DB_URL: '',
        SESSION_DRIVER: 'database',
        SESSION_COOKIE: 'gfp_end_to_end',
        SANCTUM_STATEFUL_DOMAINS: 'localhost:5174',
        CACHE_STORE: 'array',
        DEMO_PASSWORD: process.env.DEMO_PASSWORD,
      },
    },
    {
      command: 'npm run build && npm exec -- vite preview --port 5174 --strictPort',
      url: baseURL,
      env: { API_TARGET: api },
      timeout: 120000,
    },
  ],
})
