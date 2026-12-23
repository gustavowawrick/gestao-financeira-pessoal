import { randomUUID } from 'node:crypto'
import { expect, test, type Page } from '@playwright/test'

async function openDemoForm(page: Page) {
  await page.goto('/login')
  await page.getByLabel('E-mail').fill('demo@example.test')
  await page.getByLabel('Senha', { exact: true }).fill(process.env.DEMO_PASSWORD!)
  await page.getByRole('button', { name: 'Entrar' }).click()
  await page.getByRole('link', { name: 'Nova transação' }).click()
}

test('recupera o rascunho sem reenviar e encerra a sessão quando a API confirma a expiração', async ({ page }) => {
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  page.on('console', item => {
    if (item.type() === 'error' && !item.text().startsWith('Failed to load resource')) errors.push(item.text())
  })
  await openDemoForm(page)
  const description = page.getByPlaceholder('Ex. Supermercado')
  const amount = page.getByPlaceholder('0,00')
  const category = page.getByRole('combobox', { name: 'Categoria' })
  await description.fill('Rascunho de teste')
  await amount.fill('42,90')
  await category.selectOption({ label: 'Alimentação' })

  let unavailable = true
  for (const path of ['user', 'categories']) {
    await page.route('**/api/' + path, route => unavailable ? route.abort() : route.continue())
  }
  await page.evaluate(() => {
    window.dispatchEvent(new Event('offline'))
    window.dispatchEvent(new Event('online'))
  })
  const retry = page.getByRole('button', { name: 'Verificar sessão' })
  const reload = page.getByRole('button', { name: 'Tentar novamente' })
  await expect(retry).toBeVisible()
  await expect(reload).toBeVisible()
  unavailable = false
  await retry.click()
  await reload.click()
  await expect(retry).toBeHidden()
  await expect(reload).toBeHidden()
  await expect(description).toHaveValue('Rascunho de teste')
  await expect(amount).toHaveValue('42,90')
  await expect(category.locator('option:checked')).toHaveText('Alimentação')

  let attempts = 0
  await page.route('**/api/transactions', route => {
    attempts++
    return route.fulfill({ status: attempts === 1 ? 419 : 401, json: {} })
  })
  const save = page.getByRole('button', { name: 'Salvar transação' })
  await save.click()
  await expect(page.getByRole('alert')).toContainText('Sessão expirada')
  await expect(description).toHaveValue('Rascunho de teste')
  expect(attempts).toBe(1)
  await save.click()
  await expect(page).toHaveURL(/\/login$/)
  await expect(description).toHaveCount(0)
  expect(attempts).toBe(2)
  expect(errors).toEqual([])
})

test('trocar de conta em outra aba descarta o formulário da conta anterior', async ({ page, context }) => {
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  await openDemoForm(page)
  const description = page.getByPlaceholder('Ex. Supermercado')
  await description.fill('Rascunho privado')

  const other = await context.newPage()
  await other.goto('/')
  await other.getByRole('button', { name: 'Sair' }).click()
  await expect(page).toHaveURL(/\/login$/)
  await expect(description).toHaveCount(0)
  await other.getByRole('link', { name: 'Criar conta' }).click()
  const password = randomUUID()
  await other.getByLabel('Nome').fill('Outra Pessoa')
  await other.getByLabel('E-mail').fill(randomUUID() + '@example.test')
  await other.getByLabel('Senha', { exact: true }).fill(password)
  await other.getByLabel('Confirme sua senha', { exact: true }).fill(password)
  await other.getByRole('button', { name: 'Criar conta' }).click()
  await expect(other.getByText('Nenhuma despesa neste mês.')).toBeVisible()

  await page.bringToFront()
  await expect(page.locator('.profile')).toContainText('Outra Pessoa')
  await expect(page.getByText('Nenhuma despesa neste mês.')).toBeVisible()
  await page.getByRole('link', { name: 'Nova transação' }).click()
  await expect(description).toHaveValue('')
  expect(errors).toEqual([])
})
