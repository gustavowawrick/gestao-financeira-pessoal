import { message, useSave } from '../hooks/finance'
import { Dialog } from './Controls'

export function DeleteDialog({ resource, id, name, close }: {
  resource: 'categories' | 'transactions'; id: number; name: string; close: () => void
}) {
  const remove = useSave(resource)
  return <Dialog title={resource === 'categories' ? 'Excluir categoria?' : 'Excluir transação?'}
    busy={remove.isPending} close={close}>
    <p>Você vai excluir <strong>{name}</strong>. Essa ação não pode ser desfeita.</p>
    {remove.error && <p role="alert">{message(remove.error)}</p>}
    <div className="actions">
      <button className="secondary" disabled={remove.isPending} onClick={close}>Cancelar</button>
      <button className="danger" disabled={remove.isPending} onClick={() =>
        remove.mutate({ id }, { onSuccess: close })}>
        {remove.isPending ? 'Excluindo…' : 'Excluir'}
      </button>
    </div>
  </Dialog>
}
