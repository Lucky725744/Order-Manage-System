const EVENT_NAME = 'app:toast'

export function showToast({ severity = 'info', summary, detail, life = 5000 }) {
  if (typeof window === 'undefined') return

  window.dispatchEvent(new CustomEvent(EVENT_NAME, {
    detail: { severity, summary, detail, life },
  }))
}

export const toastEventName = EVENT_NAME
