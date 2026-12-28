type ConfirmDeleteOptions = {
  title?: string
  description?: string
  confirmLabel?: string
}

let pending: ((value: boolean) => void) | null = null

export function useConfirmDelete() {
  const open = useState('confirm-delete-open', () => false)
  const title = useState('confirm-delete-title', () => 'Hapus data?')
  const description = useState('confirm-delete-description', () => 'Data akan dihapus. Lanjutkan?')
  const confirmLabel = useState('confirm-delete-label', () => 'Hapus')

  function settle(value: boolean) {
    pending?.(value)
    pending = null
    open.value = false
  }

  function confirmDelete(options: ConfirmDeleteOptions = {}) {
    pending?.(false)
    title.value = options.title ?? 'Hapus data?'
    description.value = options.description ?? 'Data akan dihapus. Lanjutkan?'
    confirmLabel.value = options.confirmLabel ?? 'Hapus'
    open.value = true

    return new Promise<boolean>((resolve) => {
      pending = resolve
    })
  }

  return {
    open,
    title,
    description,
    confirmLabel,
    confirmDelete,
    accept: () => settle(true),
    cancel: () => settle(false)
  }
}
