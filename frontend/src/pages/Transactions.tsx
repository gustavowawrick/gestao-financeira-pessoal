import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { Plus } from 'lucide-react'
import { Loading, MonthPicker, Retry } from '../components/Controls'
import { DeleteDialog } from '../components/DeleteDialog'
import { TransactionTable } from '../components/TransactionTable'
import { useCalendar, useCategories, useTransactions } from '../hooks/finance'
import { validMonth } from '../lib/calendar'
import type { Category, Transaction } from '../types'

function transactionFilters(raw: URLSearchParams, categories?: Category[]) {
  const month = raw.get('month')
  const params = new URLSearchParams()
  if (validMonth(month)) params.set('month', month)
  const type = raw.get('type')
  if (type === 'income' || type === 'expense') params.set('type', type)
  const options = categories?.filter(c => !params.has('type') || c.type === type)
  const category = raw.get('category_id')
  if (category && /^\d+$/.test(category) && (!options || options.some(c => String(c.id) === category))) {
    params.set('category_id', category)
  }
  const q = raw.get('q')?.slice(0, 120)
  if (q) params.set('q', q)
  const page = raw.get('page')
  if (page && /^[1-9]\d*$/.test(page) && Number(page) > 1 && Number(page) <= 2147483647) {
    params.set('page', page)
  }
  return { params, options }
}

export function Transactions() {
  const [raw, setParams] = useSearchParams()
  const [remove, setRemove] = useState<Transaction>()
  const { month } = useCalendar(raw.get('month'))
  const categories = useCategories()
  const { params, options } = transactionFilters(raw, categories.data?.data)

  const waiting = params.has('category_id') && !options
  const list = useTransactions({ ...Object.fromEntries(params), month }, !waiting)
  const meta = list.data?.meta
  const overflow = !!meta && meta.current_page > meta.last_page
  if (overflow) {
    if (meta.last_page > 1) params.set('page', String(meta.last_page))
    else params.delete('page')
  }
  const normalized = params.toString()
  const search = normalized ? '?' + normalized : ''
  useEffect(() => {
    if (normalized !== raw.toString()) setParams(normalized, { replace: true })
  }, [normalized, raw, setParams])

  function change(name: string, value: string) {
    const next = new URLSearchParams(params)
    if (name !== 'page') next.delete('page')
    if (value) next.set(name, value)
    else next.delete(name)
    const { params: filtered } = transactionFilters(next, categories.data?.data)
    setParams(filtered, { replace: name === 'q' })
  }

  return <>
    <div className="line page-title">
      <h1>Transações</h1>
      <Link className="primary" to={'/transactions/new' + search}><Plus />Nova transação</Link>
    </div>
    <section className="panel">
      <div className="filters">
        <MonthPicker value={month} onChange={m => change('month', m)} />
        <select aria-label="Tipo" className="form-select" value={params.get('type') ?? ''} onChange={e => change('type', e.target.value)}>
          <option value="">Todos os tipos</option><option value="income">Receitas</option><option value="expense">Despesas</option>
        </select>
        <select aria-label="Categoria" disabled={!options} className="form-select" value={params.get('category_id') ?? ''}
          onChange={e => change('category_id', e.target.value)}>
          <option value="">Todas as categorias</option>
          {options?.map(c => <option key={c.id} value={c.id}>{c.name}{!params.has('type') && (c.type === 'income' ? ' · Receita' : ' · Despesa')}</option>)}
        </select>
        <input className="form-control" type="search" aria-label="Buscar descrição" placeholder="Buscar descrição"
          maxLength={120} value={params.get('q') ?? ''} onChange={e => change('q', e.target.value)} />
      </div>
      {params.size > 0 && <button className="clear" onClick={() => setParams({})}>Limpar filtros</button>}
      {categories.isError && <Retry retry={categories.refetch} />}
      {(overflow || (list.isPending && !(waiting && categories.isError))) && <Loading label="transações" />}
      {list.isError && <Retry retry={list.refetch} />}
      {list.data && !overflow && <TransactionTable rows={list.data.data} search={search} remove={setRemove} />}
      {meta && !overflow && meta.last_page > 1 && <div role="group" aria-label="Paginação" className="line pagination-row">
        <button className="secondary" disabled={meta.current_page <= 1}
          onClick={() => change('page', String(meta.current_page - 1))}>Anterior</button>
        <span aria-live="polite">{meta.current_page} de {meta.last_page}</span>
        <button className="secondary" disabled={meta.current_page >= meta.last_page}
          onClick={() => change('page', String(meta.current_page + 1))}>Próxima</button>
      </div>}
    </section>
    {remove && <DeleteDialog resource="transactions" id={remove.id} name={remove.description}
      close={() => setRemove(undefined)} />}
  </>
}
