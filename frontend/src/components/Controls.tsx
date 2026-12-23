import { useEffect, useRef, type ReactNode } from 'react'
import { CalendarDays, ChevronLeft, ChevronRight, X } from 'lucide-react'
import { monthLabel, shiftMonth, validMonth } from '../lib/calendar'
import type { Kind } from '../types'

export function MonthPicker({ value, onChange }: { value: string; onChange: (month: string) => void }) {
  return <div className="month-picker">
    <button aria-label="Mês anterior" disabled={value === '0001-01'} onClick={() => onChange(shiftMonth(value, -1))}><ChevronLeft /></button>
    <label><CalendarDays />{monthLabel(value)}
      <input aria-label="Mês" type="month" min="0001-01" max="9999-12" value={value} onClick={e => e.currentTarget.showPicker?.()}
        onChange={e => validMonth(e.target.value) && onChange(e.target.value)} />
    </label>
    <button aria-label="Próximo mês" disabled={value === '9999-12'} onClick={() => onChange(shiftMonth(value, 1))}><ChevronRight /></button>
  </div>
}

export function KindPicker({ value, onChange }: { value: Kind; onChange: (kind: Kind) => void }) {
  return <div className="kind-picker" role="group" aria-label="Tipo">
    {(['expense', 'income'] as const).map(kind => <button key={kind} type="button"
      aria-pressed={kind === value} onClick={() => onChange(kind)}>
      {kind === 'expense' ? 'Despesa' : 'Receita'}
    </button>)}
  </div>
}

export function Dialog({ title, close, children, busy }: {
  title: string; close: () => void; children: ReactNode; busy: boolean
}) {
  const ref = useRef<HTMLDialogElement>(null)
  useEffect(() => {
    const dialog = ref.current!
    dialog.showModal()
    return () => dialog.close()
  }, [])
  return <dialog ref={ref} aria-labelledby="dialog-title" onCancel={e => {
    e.preventDefault()
    if (!busy) close()
  }}>
    <div className="line"><h2 id="dialog-title">{title}</h2>
      <button aria-label="Fechar" disabled={busy} onClick={close}><X /></button>
    </div>
    {children}
  </dialog>
}

export function Loading({ label }: { label: string }) {
  return <p className="empty" role="status">Carregando {label}…</p>
}

export function Retry({ retry }: { retry: () => void }) {
  return <div className="empty" role="alert">Não foi possível carregar os dados.
    <button className="secondary" onClick={retry}>Tentar novamente</button>
  </div>
}
