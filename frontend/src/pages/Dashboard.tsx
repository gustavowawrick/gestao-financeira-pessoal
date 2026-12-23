import { lazy, Suspense } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { ArrowDownLeft, ArrowRight, ArrowUpRight, Plus, Wallet } from 'lucide-react'
import { useCalendar, useSummary, useTransactions } from '../hooks/finance'
import { money } from '../lib/money'
import { Loading, MonthPicker, Retry } from '../components/Controls'
import { TransactionTable } from '../components/TransactionTable'

const Charts = lazy(() => import('../components/Charts'))

export function Dashboard() {
  const [params, setParams] = useSearchParams()
  const { month } = useCalendar(params.get('month'))
  const summary = useSummary(month)
  const latest = useTransactions({ month })
  const data = summary.data
  const search = '?month=' + month
  return <>
    <div className="line page-title">
      <h1>Visão geral</h1>
      <MonthPicker value={month} onChange={month => setParams({ month })} />
      <Link className="primary" to={'/transactions/new' + search}><Plus />Nova transação</Link>
    </div>
    {summary.isPending && <Loading label="resumo" />}
    {summary.isError && <Retry retry={summary.refetch} />}
    {data && <>
      <div className="totals">
        <div className="panel"><span><ArrowDownLeft />Receitas</span><strong>{money(data.income_cents)}</strong></div>
        <div className="panel"><span><ArrowUpRight />Despesas</span><strong>{money(data.expense_cents)}</strong></div>
        <div className="panel"><span><Wallet />Saldo</span><strong>{money(data.balance_cents)}</strong></div>
      </div>
      <Suspense fallback={<Loading label="gráficos" />}><Charts data={data} /></Suspense>
    </>}
    <section className="panel">
      <div className="line">
        <h2>Últimas transações</h2>
        <Link to={'/transactions' + search}>Ver todas <ArrowRight /></Link>
      </div>
      {latest.isPending && <Loading label="transações" />}
      {latest.isError && <Retry retry={latest.refetch} />}
      {latest.data && <TransactionTable rows={latest.data.data.slice(0, 5)} search={search} />}
    </section>
  </>
}
