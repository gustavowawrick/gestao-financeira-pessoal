import { test } from 'node:test'
import assert from 'node:assert/strict'
import { calendarDay, monthLabel, shiftMonth, validMonth } from '../src/lib/calendar.ts'

test('a data usa o fuso da sessão na virada do mês', () => {
  const instant = new Date('2024-03-01T01:30:00Z')
  assert.equal(calendarDay('America/Sao_Paulo', instant), '2024-02-29')
  assert.equal(calendarDay('UTC', instant), '2024-03-01')
})

test('aceita somente meses de calendário completos', () => {
  for (const month of [null, '0000-01', '2026-00', '2026-13', '2026-1', '10000-01']) {
    assert.equal(validMonth(month), false)
  }
  assert.equal(validMonth('2026-12'), true)
})

test('a navegação atravessa anos sem sair do intervalo do seletor', () => {
  assert.equal(shiftMonth('2026-12', 1), '2027-01')
  assert.equal(shiftMonth('2026-01', -1), '2025-12')
  assert.equal(shiftMonth('0001-01', -1), '0001-01')
  assert.equal(shiftMonth('9999-12', 1), '9999-12')
})

test('exibe o mês por extenso sem deslocar o ano', () => {
  assert.equal(monthLabel('2025-01'), 'janeiro de 2025')
  assert.equal(monthLabel('2024-12'), 'dezembro de 2024')
})
