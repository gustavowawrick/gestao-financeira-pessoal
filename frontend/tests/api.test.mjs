import { test } from 'node:test'
import assert from 'node:assert/strict'
import { AxiosError } from 'axios'
import { failure } from '../src/lib/api.ts'

test('distingue autenticação, sessão, validação, limite de tentativas e falha interna', () => {
  for (const [status, expected] of [
    [401, 'Entre novamente'],
    [419, 'Sessão expirada'],
    [422, 'Confira os campos'],
    [429, 'Muitas tentativas'],
    [503, 'Erro no servidor'],
  ]) {
    const error = new AxiosError('detalhe interno', undefined, undefined, undefined, { status })
    assert.ok(failure(error).startsWith(expected), String(status))
    assert.ok(!failure(error).includes('detalhe interno'))
  }
})

test('uma resposta ausente não afirma que a gravação falhou', () => {
  for (const error of [new AxiosError('timeout'), new Error('rede indisponível')]) {
    assert.match(failure(error), /Não foi possível confirmar a operação/)
  }
})
