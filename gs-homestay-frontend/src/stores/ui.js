import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useUiStore = defineStore('ui', () => {
  const toasts = ref([])
  let seq = 0

  function dismiss(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  // type: success | error | warning | info
  function notify(message, type = 'info', timeout = 4500) {
    const id = ++seq
    toasts.value.push({ id, message, type })
    if (timeout) setTimeout(() => dismiss(id), timeout)
  }

  return { toasts, notify, dismiss }
})
