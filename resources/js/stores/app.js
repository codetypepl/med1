import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useAppStore = defineStore('app', () => {
  const isLoading = ref(false)
  const globalError = ref(null)

  const hasGlobalError = computed(() => !!globalError.value)

  const setLoading = (loading) => {
    isLoading.value = loading
  }

  const setGlobalError = (error) => {
    globalError.value = typeof error === 'string' ? error : error.message
  }

  const clearGlobalError = () => {
    globalError.value = null
  }

  return {
      isLoading,
    globalError,

      hasGlobalError,

      setLoading,
    setGlobalError,
    clearGlobalError
  }
})