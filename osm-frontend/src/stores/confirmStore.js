import { defineStore } from 'pinia'
import { ref } from 'vue'
import { showToast } from '@/utils/toast'

const defaults = {
  title: 'Please confirm',
  message: 'Are you sure you want to continue?',
  confirmLabel: 'Confirm',
  cancelLabel: 'Cancel',
  severity: 'info',
  icon: '',
}

export const useConfirmStore = defineStore('confirmation', () => {
  const isOpen = ref(false)
  const loading = ref(false)
  const error = ref('')
  const title = ref(defaults.title)
  const message = ref(defaults.message)
  const confirmLabel = ref(defaults.confirmLabel)
  const cancelLabel = ref(defaults.cancelLabel)
  const severity = ref(defaults.severity)
  const icon = ref(defaults.icon)

  let resolvePending = null
  let confirmAction = null
  let cancelAction = null

  function reset(result) {
    const resolve = resolvePending
    resolvePending = null
    confirmAction = null
    cancelAction = null
    isOpen.value = false
    loading.value = false
    error.value = ''
    title.value = defaults.title
    message.value = defaults.message
    confirmLabel.value = defaults.confirmLabel
    cancelLabel.value = defaults.cancelLabel
    severity.value = defaults.severity
    icon.value = defaults.icon
    resolve?.(result)
  }

  function confirm(options = {}) {
    if (resolvePending) return Promise.resolve(false)

    title.value = options.title || defaults.title
    message.value = options.message || defaults.message
    confirmLabel.value = options.confirmLabel || defaults.confirmLabel
    cancelLabel.value = options.cancelLabel || defaults.cancelLabel
    severity.value = options.severity || defaults.severity
    icon.value = options.icon || defaults.icon
    confirmAction = options.onConfirm || null
    cancelAction = options.onCancel || null
    error.value = ''
    isOpen.value = true

    return new Promise((resolve) => {
      resolvePending = resolve
    })
  }

  async function accept() {
    if (loading.value) return

    loading.value = true
    error.value = ''
    try {
      const result = await confirmAction?.()
      if (result === false) {
        error.value = 'The action was not completed. You can retry or cancel.'
        showToast({ severity: 'error', summary: 'Action not completed', detail: error.value })
        return
      }
      reset(true)
    } catch (actionError) {
      error.value = actionError?.message || 'The action could not be completed. Please try again.'
      showToast({ severity: 'error', summary: 'Action failed', detail: error.value })
    } finally {
      if (isOpen.value) loading.value = false
    }
  }

  function cancel() {
    if (loading.value) return
    const action = cancelAction
    reset(false)
    try {
      action?.()
    } catch {}
  }

  function handleVisibilityChange(visible) {
    if (!visible && isOpen.value) cancel()
  }

  return {
    isOpen, loading, error, title, message, confirmLabel, cancelLabel, severity, icon,
    confirm, accept, cancel, handleVisibilityChange,
  }
})
