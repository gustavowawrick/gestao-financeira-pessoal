import { Link } from 'react-router-dom'
import { Pencil, Trash2 } from 'lucide-react'
import { money } from '../lib/money'
import type { Transaction } from '../types'

export function TransactionTable({ rows, search, remove }: {
  rows: Transaction[]; search: string; remove?: (row: Transaction) => void
}) {
  if (!rows.length) return <div className="empty" role="status">Nenhuma transação encontrada.</div>
  return <table className="ledger" aria-label={remove ? 'Transações filtradas' : 'Últimas transações'}>
    <thead><tr><th>Descrição</th><th>Categoria</th><th>Data</th><th>Tipo</th>
      <th className="text-end">Valor</th>{remove && <th className="text-end">Ações</th>}</tr></thead>
    <tbody>{rows.map(row => {
      const income = row.type === 'income'
      const edit = '/transactions/' + row.id + '/edit' + search
      return <tr key={row.id}>
        <td><Link to={edit}>{row.description}</Link></td>
        <td><span className="dot" style={{ background: row.category.color }} />{row.category.name}</td>
        <td>{row.occurred_on.split('-').reverse().join('/')}</td>
        <td>{income ? 'Receita' : 'Despesa'}</td>
        <td className={'text-end amount ' + row.type}>{income ? '+' : '−'} {money(row.amount_cents)}</td>
        {remove && <td className="text-end">
          <Link className="icon" aria-label={'Editar ' + row.description} to={edit}><Pencil /></Link>
          <button aria-label={'Excluir ' + row.description} onClick={() => remove(row)}><Trash2 /></button>
        </td>}
      </tr>
    })}</tbody>
  </table>
}
