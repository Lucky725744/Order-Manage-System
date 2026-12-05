import { watch } from 'vue'
import { showToast } from '@/utils/toast'

export function useStoreToasts(store, fields) {
  fields.forEach(({ key, severity = 'error', summary }) => {
    watch(() => store[key], (message) => {
      if (message) showToast({ severity, summary, detail: message })
    })
  })
}
