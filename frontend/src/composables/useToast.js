import { useToastStore } from '../stores/toast'

export function useToast() {
  const store = useToastStore()
  return {
    success: (m) => store.add({ kind: 'success', message: m }),
    error: (m) => store.add({ kind: 'error', message: m }),
    info: (m) => store.add({ kind: 'info', message: m }),
  }
}
