const formatter = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
export const money = (cents: number) => formatter.format(cents / 100)

export function parseCents(input: string): number | null {
  const text = input.trim()
  if (!/^(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2})?$/.test(text)) return null
  const [units, decimals = ''] = text.split(',')
  const cents = Number(units.replaceAll('.', '') + decimals.padEnd(2, '0'))
  return cents > 0 && cents <= 100_000_000 ? cents : null
}

export function formatAmount(input: string) {
  const cents = parseCents(input)
  return cents === null ? input : money(cents).replace(/^R\$\s*/, '')
}
