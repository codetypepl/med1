import { ref } from 'vue'

const toasts = ref([])

export const useToast = () => {
  const showToast = (message, type = 'error') => {
    const toast = {
      id: Date.now() + Math.random(),
      message,
      type,
      visible: true
    }
    
    toasts.value.push(toast)
    
    const autoHideTimer = setTimeout(() => {
      hideToast(toast.id)
    }, 4000)
    
    toast.autoHideTimer = autoHideTimer
  }

  const error = (message) => showToast(message, 'error')
  const success = (message) => showToast(message, 'success')
  const warning = (message) => showToast(message, 'warning')
  const info = (message) => showToast(message, 'info')
  
  const pauseAutoHide = (toast) => {
    if (toast.autoHideTimer) {
      clearTimeout(toast.autoHideTimer)
      toast.autoHideTimer = null
    }
  }

  const resumeAutoHide = (toast) => {
    if (!toast.autoHideTimer) {
      toast.autoHideTimer = setTimeout(() => {
        hideToast(toast.id)
      }, 2000)
    }
  }

  const hideToast = (id) => {
    const index = toasts.value.findIndex(t => t.id === id)
    if (index > -1) {
      const toast = toasts.value[index]
      if (toast.autoHideTimer) {
        clearTimeout(toast.autoHideTimer)
        toast.autoHideTimer = null
      }
      toasts.value.splice(index, 1)
    }
  }
  
  return {
    toasts,
    showToast,
    error,
    success,
    warning,
    info,
    hideToast,
    pauseAutoHide,
    resumeAutoHide
  }
}