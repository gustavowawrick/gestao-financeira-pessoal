import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { KindPicker, Loading, Retry } from '../components/Controls'
import { useCalendar, useCategories, useSave, useTransaction, message, validation } from '../hooks/finance'
import { formatAmount, money, parseCents } from '../lib/money'
import type { Category, Kind, Transaction } from '../types'

export function TransactionForm() {
  const categories = useCategories()
  const { id } = useParams()
  const detail = useTransaction(id)
  if (categories.isError && !categories.data) return <Retry retry={categories.refetch} />
  if (id && detail.isError && !detail.data) return <><p role="alert">{message(detail.error)}</p><Link to="/transactions">Voltar à lista</Link></>
  if (!categories.data || (id && !detail.data)) return <Loading label="formulário" />
  return <>
    {(categories.isError || detail.isError) && <Retry retry={() => {
      if (categories.isError) void categories.refetch()
      if (id && detail.isError) void detail.refetch()
    }} />}
    <Editor key={id ?? 'new'} categories={categories.data.data} row={id ? detail.data?.data : undefined} />
  </>
}

function Editor({ categories, row }: { categories: Category[]; row?: Transaction }) {
  const [params] = useSearchParams()
  const navigate = useNavigate()
  const save = useSave('transactions')
  const { month, today, currentMonth } = useCalendar(params.get('month'))
  const [kind, setKind] = useState<Kind>(row?.type ?? (params.get('type') === 'income' ? 'income' : 'expense'))
  const [amount, setAmount] = useState(row ? money(row.amount_cents).replace(/^R\$\s*/, '') : '')
  const [invalid, setInvalid] = useState(false)
  const options = categories.filter(c => c.type === kind)
  const back = '/transactions' + (params.size ? '?' + params.toString() : '')
  const errors = validation(save.error)
  const initialDate = month === currentMonth ? today : month + '-01'

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const cents = parseCents(amount)
    if (cents === null) return setInvalid(true)
    const fields = new FormData(event.currentTarget)
    const date = String(fields.get('occurred_on'))
    const data = {
      type: kind, category_id: Number(fields.get('category_id')), amount_cents: cents,
      description: fields.get('description'), occurred_on: date,
    }
    save.mutate({ id: row?.id, data }, {
      onSuccess: () => {
        const savedMonth = date.slice(0, 7)
        const target = row && savedMonth === month ? back : '/transactions?month=' + savedMonth
        navigate(target, { replace: true })
      },
    })
  }

  return <section className="panel entry">
    <h1>{row ? 'Editar transação' : 'Nova transação'}</h1>
    <form onSubmit={submit}>
      <fieldset disabled={save.isPending} className="stack">
        <KindPicker value={kind} onChange={setKind} />
        <label>Descrição
          <input name="description" className="form-control" placeholder="Ex. Supermercado" required maxLength={120}
            defaultValue={row?.description} />
          <small>{errors.description?.[0]}</small>
        </label>
        <div className="pair">
          <label>Valor (R$)
            <input className="form-control" aria-label="Valor (R$)" aria-describedby="amount-error"
              aria-invalid={invalid || !!errors.amount_cents} inputMode="decimal" placeholder="0,00" required value={amount}
              onChange={e => { setAmount(e.target.value); setInvalid(false) }}
              onBlur={() => setAmount(formatAmount(amount))} />
            <small id="amount-error" role={invalid ? 'alert' : undefined}>{invalid ? 'Use um valor entre R$ 0,01 e R$ 1.000.000,00.' : errors.amount_cents?.[0]}</small>
          </label>
          <label>Data
            <input name="occurred_on" type="date" required className="form-control" defaultValue={row?.occurred_on ?? initialDate} />
            <small>{errors.occurred_on?.[0]}</small>
          </label>
        </div>
        <label>Categoria
          <select key={kind} className="form-select" name="category_id" required
            defaultValue={row?.type === kind ? row.category.id : ''}>
            <option value="">Selecione uma categoria</option>
            {options.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
          <small>{errors.category_id?.[0]}</small>
        </label>
        {!options.length && <Link to="/categories">Cadastre uma categoria deste tipo</Link>}
        {save.error && <div role="alert">{message(save.error)}</div>}
        <div className="actions"><Link className="secondary" to={back}>Cancelar</Link>
          <button className="primary" disabled={!options.length}>{save.isPending ? 'Salvando…' : 'Salvar transação'}</button>
        </div>
      </fieldset>
    </form>
  </section>
}
