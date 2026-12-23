import { useState, type FormEvent } from 'react'
import { ArrowRight, Eye, EyeOff, LockKeyhole, Mail, UserRound, type LucideIcon } from 'lucide-react'
import { Link } from 'react-router-dom'
import { isAxiosError } from 'axios'
import { useAuth } from '../auth/useAuth'
import { failure } from '../lib/api'

type FieldProps = {
  name: string
  label: string
  placeholder: string
  autoComplete: string
  icon: LucideIcon
  error?: string
}

function Field({ name, label, placeholder, autoComplete, icon: Icon, error }: FieldProps) {
  const [visible, setVisible] = useState(false)
  const password = name.startsWith('password')
  const type = password && !visible ? 'password' : name === 'email' ? 'email' : 'text'

  return (
    <div className="field">
      <label htmlFor={name}>{label}</label>
      <div className="field-box">
        <Icon size={19} aria-hidden />
        <input id={name} name={name} type={type} required autoComplete={autoComplete}
          placeholder={placeholder} aria-invalid={!!error}
          aria-describedby={error ? name + '-error' : undefined} />
        {password && (
          <button type="button" aria-label={(visible ? 'Ocultar ' : 'Mostrar ') + (name === 'password' ? 'senha' : 'confirmação da senha')}
            onClick={() => setVisible(!visible)}>
            {visible ? <EyeOff size={19} /> : <Eye size={19} />}
          </button>
        )}
      </div>
      {error && <small id={name + '-error'}>{error}</small>}
    </div>
  )
}

export function AuthPage({ action }: { action: 'login' | 'register' }) {
  const register = action === 'register'
  const { authenticate } = useAuth()
  const [busy, setBusy] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [message, setMessage] = useState('')

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (busy) return
    const fields = new FormData(event.currentTarget)
    setBusy(true)
    setErrors({})
    setMessage('')
    try {
      await authenticate(action, fields)
    } catch (error) {
      const issues = isAxiosError(error) && error.response?.data?.errors
      if (issues) setErrors(issues)
      setMessage(failure(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <main className="auth">
      <section className="scenery" aria-label="Gestão Financeira Pessoal">
        <div className="brand"><img src="/mark.svg" alt="" />Gestão Financeira</div>
        <h2>Suas finanças,<br /><span>em perspectiva.</span></h2>
      </section>
      <section className="access">
        <div className="form-wrap">
          <h1>{register ? 'Crie sua conta' : 'Boas-vindas!'}</h1>
          <p>{register ? 'Cadastre-se para organizar suas finanças.' : 'Entre para acompanhar suas finanças.'}</p>
          <form onSubmit={submit} noValidate>
            <fieldset disabled={busy}>
              {register && <Field name="name" icon={UserRound} label="Nome" autoComplete="name"
                placeholder="Seu nome" error={errors.name?.[0]} />}
              <Field name="email" icon={Mail} label="E-mail" autoComplete="email"
                placeholder="voce@exemplo.com" error={errors.email?.[0]} />
              <Field name="password" icon={LockKeyhole} label="Senha"
                autoComplete={register ? 'new-password' : 'current-password'}
                placeholder={register ? 'Pelo menos 8 caracteres' : 'Digite sua senha'} error={errors.password?.[0]} />
              {register && <Field name="password_confirmation" icon={LockKeyhole} label="Confirme sua senha"
                autoComplete="new-password" placeholder="Repita sua senha" error={errors.password_confirmation?.[0]} />}
              {message && <div role="alert">{message}</div>}
              <button className="primary w-100" type="submit">
                {busy ? 'Aguarde…' : register ? 'Criar conta' : 'Entrar'}
                {!busy && <ArrowRight size={19} />}
              </button>
            </fieldset>
          </form>
          <footer>
            {register ? 'Já tem uma conta? ' : 'Ainda não tem uma conta? '}
            <Link to={register ? '/login' : '/register'}>{register ? 'Entrar' : 'Criar conta'}</Link>
          </footer>
        </div>
      </section>
    </main>
  )
}
