import { useQuery, useQueryClient } from '@tanstack/react-query'
import { isAxiosError } from 'axios'
import { api } from '../lib/api'

type User = { id: number; name: string; email: string; timezone: string }
type Session = { data: User }
const key = ['session']
export const sessionChannel = 'gestao-financeira-session'

export function useAuth() {
  const client = useQueryClient()
  const session = useQuery({
    queryKey: key,
    queryFn: async ({ signal }) => {
      try {
        const { data } = await api.get<Session>('/api/user', { signal })
        return data.data
      } catch (error) {
        if (isAxiosError(error) && error.response?.status === 401) return null
        throw error
      }
    },
    staleTime: 30000,
    networkMode: 'always',
    refetchOnWindowFocus: 'always',
    refetchOnReconnect: 'always',
  })

  async function changeSession(user: User | null) {
    await client.cancelQueries({ queryKey: key })
    client.setQueryData(key, user)
    if (typeof BroadcastChannel !== 'undefined') {
      const channel = new BroadcastChannel(sessionChannel)
      channel.postMessage('changed')
      channel.close()
    }
  }

  function expireSession() {
    if (client.getQueryData<User | null>(key)?.id === session.data?.id) {
      client.setQueryData(key, null)
    }
  }

  async function authenticate(action: 'login' | 'register', fields: FormData) {
    await api.get('/sanctum/csrf-cookie')
    const { data } = await api.post<Session>('/api/' + action, Object.fromEntries(fields))
    await changeSession(data.data)
  }

  async function logout() {
    try {
      await api.get('/sanctum/csrf-cookie')
      await api.post('/api/logout')
    } catch (error) {
      if (!isAxiosError(error) || error.response?.status !== 401) throw error
    }
    await changeSession(null)
  }

  return { session, authenticate, logout, expireSession }
}
