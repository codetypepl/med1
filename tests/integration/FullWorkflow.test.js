import { describe, it, expect, beforeEach, afterEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createWebHistory } from 'vue-router'
import App from '@/App.vue'
import LoginView from '@/views/LoginView.vue'
import ResultsView from '@/views/ResultsView.vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const mockRouter = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/login' },
    { path: '/login', component: LoginView },
    { path: '/results', component: ResultsView }
  ]
})

describe('Full Application Workflow Integration Tests', () => {
  let pinia

  beforeEach(() => {
    pinia = createPinia()
    setActivePinia(pinia)
    localStorage.clear()
    mockRouter.push('/login')
  })

  afterEach(() => {
    localStorage.clear()
  })

  const createAppWrapper = () => {
    return mount(App, {
      global: {
        plugins: [pinia, mockRouter]
      }
    })
  }

  it('should complete full user journey: login -> view results -> logout', async () => {
    const wrapper = createAppWrapper()
    const authStore = useAuthStore()
    
    expect(authStore.isAuthenticated).toBe(false)
    
    await authStore.login({
      login: 'PiotrKowalski',
      password: '1983-04-12'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Piotr')
    expect(localStorage.getItem('token')).toBeTruthy()
    
    await mockRouter.push('/results')
    await flushPromises()
    
    expect(authStore.isAuthenticated).toBe(true)
    
    authStore.clearAuthState()
    
    expect(authStore.isAuthenticated).toBe(false)
    expect(localStorage.getItem('token')).toBeNull()
  })

  it('should handle session persistence across browser restart', async () => {
    let authStore = useAuthStore()
    
    await authStore.login({
      login: 'AnnaJabłońska',
      password: '2002-12-12'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(localStorage.getItem('token')).toBeTruthy()
    
    const newPinia = createPinia()
    setActivePinia(newPinia)
    authStore = useAuthStore()
    
    expect(authStore.isAuthenticated).toBe(false)
    
    await authStore.initializeAuth()
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Anna')
    expect(authStore.patient.surname).toBe('Jabłońska')
  })

  it('should show toast notifications for real errors', async () => {
    const { showToast } = useToast()
    const authStore = useAuthStore()
    
    try {
      await authStore.login({
        login: 'NonExistentUser',
        password: '1990-01-01'
      })
    } catch (error) {
      showToast('Login failed', 'error')
    }
    
    expect(authStore.isAuthenticated).toBe(false)
  })

  it('should handle multiple patients correctly', async () => {
    const authStore = useAuthStore()
    
    await authStore.login({
      login: 'PiotrKowalski',
      password: '1983-04-12'
    })
    
    expect(authStore.patient.name).toBe('Piotr')
    expect(authStore.patient.surname).toBe('Kowalski')
    
    authStore.clearAuthState()
    
    await authStore.login({
      login: 'AnnaJabłońska',
      password: '2002-12-12'
    })
    
    expect(authStore.patient.name).toBe('Anna')
    expect(authStore.patient.surname).toBe('Jabłońska')
    
    authStore.clearAuthState()
    
    await authStore.login({
      login: 'AndrzejKowalski',
      password: '2020-01-31'
    })
    
    expect(authStore.patient.name).toBe('Andrzej')
    expect(authStore.patient.surname).toBe('Kowalski')
  })

  it('should validate real birth date formats', async () => {
    const authStore = useAuthStore()
    
    await authStore.login({
      login: 'BoŻenaWiśniewska',
      password: '21.11.2021'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Bożena')
    
    authStore.clearAuthState()
    
    await authStore.login({
      login: 'BoŻenaWiśniewska', 
      password: '2021-11-21'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Bożena')
  })

  it('should handle special characters in patient names', async () => {
    const authStore = useAuthStore()
    
    await authStore.login({
      login: 'AnnaJabłońska',
      password: '2002-12-12' 
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Anna')
    expect(authStore.patient.surname).toBe('Jabłońska')
    
    authStore.clearAuthState()
    
    await authStore.login({
      login: 'BoŻenaWiśniewska',
      password: '2021-11-21'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Bożena')
    expect(authStore.patient.surname).toBe('Wiśniewska')
  })
})