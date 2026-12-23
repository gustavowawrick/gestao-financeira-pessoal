import { useEffect, useState } from 'react'
import { NavLink, Outlet } from 'react-router-dom'
import { ArrowLeftRight, LayoutDashboard, LogOut, Tags } from 'lucide-react'
import { useAuth } from '../auth/useAuth'
import { failure } from '../lib/api'

export function Layout({ name }: { name: string }) {
  const { logout, session } = useAuth()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const [notice, setNotice] = useState<{ text: string }>()
  useEffect(() => {
    if (!notice) return
    const timer = window.setTimeout(() => setNotice(undefined), 4000)
    return () => window.clearTimeout(timer)
  }, [notice])

  async function signOut() {
    setBusy(true)
    try {
      await logout()
    } catch (error) {
      setError(failure(error))
      setBusy(false)
    }
  }

  return <div className="workspace">
    <aside>
      <div className="brand"><img src="/mark.svg" alt="" />Gestão Financeira</div>
      <nav aria-label="Principal">
        <NavLink to="/"><LayoutDashboard />Visão geral</NavLink>
        <NavLink to="/transactions"><ArrowLeftRight />Transações</NavLink>
        <NavLink to="/categories"><Tags />Categorias</NavLink>
      </nav>
      <div className="profile">
        <span>{name[0]?.toUpperCase()}</span><strong title={name}>{name}</strong>
        <button title="Sair" aria-label="Sair" disabled={busy} onClick={signOut}><LogOut /></button>
      </div>
    </aside>
    <main>
      {error && <p role="alert">{error}</p>}
      {session.isError && <div className="empty" role="alert">
        Não foi possível atualizar a sessão. Confira sua conexão antes de salvar.
        <button className="secondary" onClick={() => session.refetch()}>Verificar sessão</button>
      </div>}
      <div role="status" className="save-notice">{notice?.text}</div>
      <Outlet context={(text: string) => setNotice({ text })} />
    </main>
  </div>
}
