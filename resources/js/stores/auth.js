
import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api, { authAPI } from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(null)
  const patient = ref(null)
  const isLoading = ref(false)

  const isAuthenticated = computed(() => {
    return !!token.value && !!patient.value
  })


  const login = async (credentials) => {
    isLoading.value = true

    try {
      const response = await authAPI.login(credentials)
      
      if (response.data.success) {
        token.value = response.data.token
        patient.value = response.data.patient

        localStorage.setItem('token', token.value)
        localStorage.setItem('patient', JSON.stringify(patient.value))

        api.defaults.headers.common['Authorization'] = `Bearer ${token.value}`

        return response.data
      } else {
        throw new Error(response.data.message || 'Login failed')
      }
    } catch (error) {
      throw error
    } finally {
      isLoading.value = false
    }
  }



  const checkStoredAuth = async () => {
    try {
      const storedToken = localStorage.getItem('token')
      const storedPatient = localStorage.getItem('patient')

      if (storedToken && storedPatient) {
        token.value = storedToken
        patient.value = JSON.parse(storedPatient)
        api.defaults.headers.common['Authorization'] = `Bearer ${storedToken}`
        return true
      }
    } catch (error) {
      clearAuthState()
    }
    return false
  }



  const clearAuthState = () => {
    token.value = null
    patient.value = null

    localStorage.removeItem('token')
    localStorage.removeItem('patient')

    delete api.defaults.headers.common['Authorization']
  }


  const initializeAuth = async () => {
    await checkStoredAuth()
  }

  const hasValidToken = () => {
    return !!token.value
  }

  const refreshToken = async () => {
    if (!token.value) {
      throw new Error('No token to refresh')
    }
    return token.value
  }

  return {
    token,
    patient,
    isLoading,

    isAuthenticated,

      login,
    checkStoredAuth,
    clearAuthState,
    initializeAuth,
    hasValidToken,
    refreshToken
  }
})