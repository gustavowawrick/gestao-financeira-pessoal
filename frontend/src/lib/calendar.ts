export function calendarDay(timeZone: string, instant = new Date()) {
  return new Intl.DateTimeFormat('sv-SE', { timeZone }).format(instant)
}

export function validMonth(value: string | null): value is string {
  return !!value && /^(?!0000)\d{4}-(0[1-9]|1[0-2])$/.test(value)
}

export const monthDate = (month: string) => new Date(month + '-01T12:00:00Z')
export function monthLabel(month: string) {
  return monthDate(month).toLocaleDateString('pt-BR', { month: 'long', year: 'numeric', timeZone: 'UTC' })
}

export function shiftMonth(month: string, delta: number) {
  const date = monthDate(month)
  date.setUTCMonth(date.getUTCMonth() + delta)
  if (date.getUTCFullYear() < 1 || date.getUTCFullYear() > 9999) return month
  return date.toISOString().slice(0, 7)
}
