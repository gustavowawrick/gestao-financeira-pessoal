export type Kind = 'income' | 'expense'
export type Category = { id: number; name: string; type: Kind; color: string }
export type Transaction = {
  id: number
  type: Kind
  amount_cents: number
  occurred_on: string
  description: string
  category: Omit<Category, 'type'>
}
export type Paginated<T> = {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}
type Month = { month: string; income_cents: number; expense_cents: number }
export type Summary = Month & {
  balance_cents: number
  expenses_by_category: { category_id: number; name: string; color: string; total_cents: number }[]
  last_6_months: Month[]
}
