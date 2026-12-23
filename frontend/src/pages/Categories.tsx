import { useState, type FormEvent } from 'react'
import { ArrowDownLeft, ArrowUpRight, Pencil, Plus, Trash2 } from 'lucide-react'
import { Dialog, KindPicker, Loading, Retry } from '../components/Controls'
import { DeleteDialog } from '../components/DeleteDialog'
import { message, useCategories, useSave } from '../hooks/finance'
import type { Category, Kind } from '../types'

const colors = ['#047857', '#1D4ED8', '#0E7490', '#7E22CE', '#BE123C', '#C2410C', '#854D0E', '#475569']

function Editor({ category, close }: { category: Category | null; close: () => void }) {
  const [kind, setKind] = useState<Kind>(category?.type ?? 'expense')
  const [color, setColor] = useState(category?.color ?? colors[0])
  const save = useSave('categories')

  function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const name = new FormData(e.currentTarget).get('name')
    save.mutate({ id: category?.id, data: { name, type: kind, color } }, { onSuccess: close })
  }

  return <Dialog title={category ? 'Editar categoria' : 'Nova categoria'} close={close} busy={save.isPending}>
    <form onSubmit={submit}>
      <fieldset disabled={save.isPending} className="stack">
        <KindPicker value={kind} onChange={setKind} />
        <label>Nome<input className="form-control" name="name" placeholder="Ex. Livros"
          required maxLength={50} defaultValue={category?.name} /></label>
        <div>Cor
          <div className="swatches">
            {colors.map(item => <button key={item} type="button" style={{ background: item }}
              aria-label={'Cor ' + item} aria-pressed={color === item} onClick={() => setColor(item)} />)}
            <input aria-label="Cor personalizada" type="color" value={color} onChange={e => setColor(e.target.value)} />
          </div>
        </div>
        {save.error && <div role="alert">{message(save.error)}</div>}
        <div className="actions">
          <button type="button" className="secondary" onClick={close}>Cancelar</button>
          <button className="primary">{save.isPending ? 'Salvando…' : 'Salvar categoria'}</button>
        </div>
      </fieldset>
    </form>
  </Dialog>
}

export function Categories() {
  const categories = useCategories()
  const [editor, setEditor] = useState<Category | null>()
  const [remove, setRemove] = useState<Category>()
  return <>
    <div className="line page-title">
      <h1>Categorias</h1>
      <button className="primary" onClick={() => setEditor(null)}><Plus />Nova categoria</button>
    </div>
    {categories.isPending && <Loading label="categorias" />}
    {categories.isError && <Retry retry={categories.refetch} />}
    {categories.data && <div className="category-grid">
      {(['expense', 'income'] as const).map(type => {
        const items = categories.data.data.filter(c => c.type === type)
        return <section className="panel" key={type}>
          <h2>{type === 'expense' ? <><ArrowUpRight /> Despesas</> : <><ArrowDownLeft /> Receitas</>} ({items.length})</h2>
          {!items.length && <p className="empty">Nenhuma categoria deste tipo.</p>}
          {items.map(item => <div className="category-row" key={item.id}>
            <span className="dot" style={{ background: item.color }} />
            <strong>{item.name}</strong>
            <button aria-label={'Editar ' + item.name} onClick={() => setEditor(item)}><Pencil /></button>
            <button aria-label={'Excluir ' + item.name} onClick={() => setRemove(item)}><Trash2 /></button>
          </div>)}
        </section>
      })}
    </div>}
    {editor !== undefined && <Editor category={editor} close={() => setEditor(undefined)} />}
    {remove && <DeleteDialog resource="categories" {...remove} close={() => setRemove(undefined)} />}
  </>
}
