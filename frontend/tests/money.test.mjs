import { test } from 'node:test'
import assert from 'node:assert/strict'
import { formatAmount, money, parseCents } from '../src/lib/money.ts'

test('converte valores brasileiros em centavos sem arredondamento', () => {
  for (const [input, expected] of [
    ['0,01', 1], ['1,2', 120], ['100', 10000], [' 1.234,56 ', 123456],
    ['1234,56', 123456], ['1.000.000,00', 100000000],
  ]) {
    assert.equal(parseCents(input), expected)
    assert.equal(parseCents(formatAmount(input)), expected)
  }
})

test('recusa zero, negativos, excesso de casas, limites e separadores incorretos', () => {
  for (const input of ['', '0', '0,00', '-1', '1.000.000,01', '1,234', '1.23', '1,', '1e2', '1,000.00']) {
    assert.equal(parseCents(input), null, input)
  }
})

test('formata entradas e exibe saldos negativos em reais', () => {
  assert.equal(formatAmount('1234,5'), '1.234,50')
  assert.equal(money(-123456).replace(/\s/g, ' '), '-R$ 1.234,56')
})

test('preserva a entrada inválida para correção sem alterar o valor digitado', () => {
  for (const input of ['12,345', '-50', '1.000.000,01', '']) {
    assert.equal(formatAmount(input), input)
  }
})
