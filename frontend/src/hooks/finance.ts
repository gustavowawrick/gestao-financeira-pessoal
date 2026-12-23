import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isAxiosError } from 'axios'
import { useOutletContext } from 'react-router-dom'
import { calendarDay, validMonth } from '../lib/calendar'
import { useAuth } from '../auth/useAuth'
import { api, failure } from '../lib/api'
import type { Category, Paginated, Summary, Transaction } from '../types'

export function useCalendar(value: string | null) {
  const { session } = useAuth()
  const today = calendarDay(session.data?.timezone ?? 'America/Sao_Paulo')
  const currentMonth = today.slice(0, 7)
  return { today, currentMonth, month: validMonth(value) ? value : currentMonth }
}

function useData<T>(resource: string, params: Record<string, string> = {}, enabled = true) {
  const { session, expireSession } = useAuth()
  return useQuery({
    queryKey: [resource.split('/')[0], session.data?.id, resource, params],
    enabled: enabled && !!session.data,
    queryFn: async ({ signal }) => {
      try {
        return (await api.get<T>('/api/' + resource, { params, signal })).data
      } catch (error) {
        if (isAxiosError(error) && error.response?.status === 401) expireSession()
        throw error
      }
    },
  })
}

export const useCategories = () => useData<{ data: Category[] }>('categories')
export const useTransactions = (params: Record<string, string>, enabled = true) =>
  useData<Paginated<Transaction>>('transactions', params, enabled)
export const useTransaction = (id?: string) =>
  useData<{ data: Transaction }>('transactions/' + id, {}, !!id)
export const useSummary = (month: string) => useData<Summary>('summary', { month })

type Change = { id?: number; data?: object }

export function useSave(resource: 'categories' | 'transactions') {
  const client = useQueryClient()
  const notify = useOutletContext<(text: string) => void>()
  const { session, expireSession } = useAuth()
  return useMutation({
    // Uma gravação offline não deve ser enviada depois, possivelmente em outra conta.
    networkMode: 'always',
    retry: false,
    mutationFn: async ({ id, data }: Change) => {
      const url = '/api/' + resource + (id ? '/' + id : '')
      if (data) return id ? api.put(url, data) : api.post(url, data)
      if (!id) throw new Error('Identificador ausente.')
      return api.delete(url)
    },
    onSuccess: async (_, { data, id }) => {
      for (const key of ['transactions', 'summary', ...(resource === 'categories' ? ['categories'] : [])]) {
        await client.invalidateQueries({ queryKey: [key] })
      }
      const label = resource === 'categories' ? 'Categoria' : 'Transação'
      notify(label + (!data ? ' excluída.' : id ? ' atualizada.' : ' cadastrada.'))
    },
    onError: async error => {
      if (!isAxiosError(error)) return
      if (error.response?.status === 401) expireSession()
      if (error.response?.status === 419) await session.refetch()
    },
  })
}

export function validation(error: unknown): Record<string, string[]> {
  return isAxiosError(error) ? error.response?.data?.errors ?? {} : {}
}

export function message(error: unknown) {
  const first = Object.values(validation(error))[0]?.[0]
  if (first) return first
  if (isAxiosError(error) && [403, 404].includes(error.response?.status ?? 0)) {
    return 'Este registro não está disponível.'
  }
  return failure(error)
}
