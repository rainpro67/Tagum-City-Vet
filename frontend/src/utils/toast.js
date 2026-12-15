import { Notify } from 'quasar'

/**
 * Shared toast notification helper backed by Quasar Notify.
 * @returns {{ success: (msg: string) => void, error: (msg: string) => void, info: (msg: string) => void, warn: (msg: string) => void }}
 */
export function useToast() {
  const show = (message, color = 'dark', icon = 'info') => {
    Notify.create({
      message,
      color,
      icon,
      position: 'bottom',
      timeout: 2800,
      textColor: 'white',
      actions: [{ icon: 'close', color: 'white', round: true, dense: true }]
    })
  }

  return {
    success: msg => show(msg, 'positive', 'check_circle'),
    error: msg => show(msg, 'negative', 'error'),
    warn: msg => show(msg, 'warning', 'warning'),
    info: msg => show(msg, 'dark', 'info')
  }
}
