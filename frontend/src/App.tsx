import { useEffect } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { Navigate, Route, Routes } from 'react-router-dom'
import { sessionChannel, useAuth } from './auth/useAuth'
import { AuthPage } from './pages/AuthPage'
import { Dashboard } from './pages/Dashboard'
import { Categories } from './pages/Categories'
import { Transactions } from './pages/Transactions'
import { TransactionForm } from './pages/TransactionForm'
import { Layout } from './components/Layout'
import './workspace.css'

export function App() {
  const { session } = useAuth()
  const client = useQueryClient()
  const userId = session.data?.id

  useEffect(() => {
    if (typeof BroadcastChannel === 'undefined') return
    const channel = new BroadcastChannel(sessionChannel)
    channel.onmessage = () => void client.invalidateQueries({ queryKey: ['session'] })
    return () => channel.close()
  }, [client])

  // Também cobre expiração e troca de conta detectadas ao voltar para a aba.
  useEffect(() => {
    client.removeQueries({
      predicate: query => query.queryKey[0] !== 'session' && query.queryKey[1] !== userId,
    })
    client.getMutationCache().clear()
  }, [client, userId])

  if (session.isPending) return <main className="status" role="status">Carregando…</main>
  if (session.isError && session.data === undefined) return (
    <main className="status">
      <p role="alert">Não foi possível verificar a sessão.</p>
      <button className="primary" onClick={() => session.refetch()}>Tentar novamente</button>
    </main>
  )

  const home = <Navigate to="/" replace />
  return (
    <Routes>
      <Route path="/login" element={session.data ? home : <AuthPage key="login" action="login" />} />
      <Route path="/register" element={session.data ? home : <AuthPage key="register" action="register" />} />
      <Route element={session.data
        ? <Layout key={session.data.id} name={session.data.name} />
        : <Navigate to="/login" replace />}>
        <Route index element={<Dashboard />} />
        <Route path="/categories" element={<Categories />} />
        <Route path="/transactions" element={<Transactions />} />
        <Route path="/transactions/new" element={<TransactionForm />} />
        <Route path="/transactions/:id/edit" element={<TransactionForm />} />
      </Route>
      <Route path="*" element={home} />
    </Routes>
  )
}
