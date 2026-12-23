import { Bar, BarChart, CartesianGrid, Pie, PieChart, Tooltip, XAxis, YAxis } from 'recharts'
import type { Summary } from '../types'
import { money } from '../lib/money'
import { monthDate, monthLabel } from '../lib/calendar'

const compact = new Intl.NumberFormat('pt-BR', { notation: 'compact', maximumFractionDigits: 1 })
const format = (value: unknown) => money(Number(value))

export default function Charts({ data }: { data: Summary }) {
  const slices = data.expenses_by_category.map(c => ({ ...c, fill: c.color }))
  const bars = data.last_6_months.map(m => ({
    ...m,
    label: monthDate(m.month).toLocaleDateString('pt-BR', { month: 'short', timeZone: 'UTC' }).replace('.', ''),
  }))

  return <div className="charts">
    <section className="panel">
      <h2>Despesas por categoria</h2>
      <p>{monthLabel(data.month)}</p>
      {slices.length ? <div className="distribution">
        <div className="ring">
          <PieChart width={176} height={176}>
            <Pie data={slices} dataKey="total_cents" nameKey="name" innerRadius={59} outerRadius={83}
              startAngle={90} endAngle={-270} isAnimationActive={false} />
            <Tooltip formatter={format} allowEscapeViewBox={{ x: true, y: true }} />
          </PieChart>
          <span>Total<strong>{money(data.expense_cents)}</strong></span>
        </div>
        <ul>{slices.map(c => <li key={c.category_id}>
          <span><i className="dot" style={{ background: c.color }} />{c.name}</span>
          <strong>{money(c.total_cents)}</strong>
        </li>)}</ul>
      </div> : <div className="empty">Nenhuma despesa neste mês.</div>}
    </section>
    <section className="panel">
      <h2>Receitas e despesas</h2>
      <p>Últimos 6 meses · até {monthLabel(bars[5].month)}</p>
      {bars.some(b => b.income_cents || b.expense_cents) ? <>
        <div className="bar-legend"><span><i className="dot" />Receitas</span><span><i className="dot" />Despesas</span></div>
        <BarChart responsive width="100%" height={176} data={bars} margin={{ right: 4, top: 8 }}>
          <CartesianGrid vertical={false} stroke="#e7eee9" strokeDasharray="4 4" />
          <XAxis dataKey="label" tickLine={false} axisLine={false} tick={{ fontSize: 12 }} />
          <YAxis tickLine={false} axisLine={false} width={64} tick={{ fontSize: 11 }}
            tickFormatter={value => 'R$ ' + compact.format(value / 100)} />
          <Tooltip formatter={format} cursor={{ fill: '#f0f6f2' }} />
          <Bar isAnimationActive={false} dataKey="income_cents" name="Receitas" fill="#0b7959" radius={[4, 4, 0, 0]} maxBarSize={20} />
          <Bar isAnimationActive={false} dataKey="expense_cents" name="Despesas" fill="#e58264" radius={[4, 4, 0, 0]} maxBarSize={20} />
        </BarChart>
        <ul className="visually-hidden">{bars.map(b => <li key={b.month}>
          {monthLabel(b.month)} — receitas {money(b.income_cents)}, despesas {money(b.expense_cents)}
        </li>)}</ul>
      </> : <div className="empty">Sem movimentações nos últimos seis meses.</div>}
    </section>
  </div>
}
