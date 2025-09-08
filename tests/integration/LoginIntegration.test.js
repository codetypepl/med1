import { describe, it, expect, beforeAll, afterAll, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import LoginView from '@/views/LoginView.vue'
import { useAuthStore } from '@/stores/auth'

describe('Login Integration Tests - Real API Calls', () => {
  let pinia

  beforeAll(() => {
    pinia = createPinia()
    setActivePinia(pinia)
  })

  afterAll(() => {
    localStorage.clear()
  })

  const createWrapper = () => {
    return mount(LoginView, {
      global: {
        plugins: [pinia],
        stubs: {
          'router-link': true,
          teleport: true
        },
        mocks: {
          $route: { query: {} },
          $router: { push: vi.fn() }
        }
      }
    })
  }

  it('should login successfully with valid credentials', async () => {
    const authStore = useAuthStore()
    
    const result = await authStore.login({
      login: 'PiotrKowalski',
      password: '1983-04-12'
    })

    expect(result.success).toBe(true)
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Piotr')
    expect(authStore.patient.surname).toBe('Kowalski')
    expect(authStore.token).toBeDefined()
    
    expect(localStorage.getItem('token')).toBeTruthy()
    expect(localStorage.getItem('patient')).toBeTruthy()
  })

  it('should fail login with invalid credentials', async () => {
    const authStore = useAuthStore()
    
    authStore.clearAuthState()
    
    await expect(authStore.login({
      login: 'InvalidUser',
      password: '1990-01-01'
    })).rejects.toThrow()

    expect(authStore.isAuthenticated).toBe(false)
    expect(authStore.token).toBeNull()
  })

  it('should handle malformed birth date validation', async () => {
    const authStore = useAuthStore()
    
    authStore.clearAuthState()
    
    await expect(authStore.login({
      login: 'PiotrKowalski',
      password: 'invalid-date'
    })).rejects.toThrow()

    expect(authStore.isAuthenticated).toBe(false)
  })

  it('should test full form submission workflow', async () => {
    const wrapper = createWrapper()
    const authStore = useAuthStore()
    
    const loginInput = wrapper.find('input[name="login"]')
    const passwordInput = wrapper.find('input[name="password"]')
    
    await loginInput.setValue('AnnaJabłońska')
    await passwordInput.setValue('2002-12-12')
    
    const form = wrapper.find('form')
    const submitPromise = form.trigger('submit.prevent')
    
    await submitPromise
    await new Promise(resolve => setTimeout(resolve, 1000))
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Anna')
    expect(authStore.patient.surname).toBe('Jabłońska')
  })

  it('should persist authentication across browser sessions', async () => {
    const authStore = useAuthStore()
    await authStore.login({
      login: 'AndrzejKowalski',
      password: '2020-01-31'
    })

    expect(authStore.isAuthenticated).toBe(true)
    
    const newPinia = createPinia()
    setActivePinia(newPinia)
    const newAuthStore = useAuthStore()
    
    await newAuthStore.initializeAuth()
    
    expect(newAuthStore.isAuthenticated).toBe(true)
    expect(newAuthStore.patient.name).toBe('Andrzej')
  })

  it('should clear auth state completely on logout', async () => {
    const authStore = useAuthStore()
    
    await authStore.login({
      login: 'PiotrKowalski',
      password: '1983-04-12'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    
    authStore.clearAuthState()
    
    expect(authStore.isAuthenticated).toBe(false)
    expect(authStore.token).toBeNull()
    expect(authStore.patient).toBeNull()
    expect(localStorage.getItem('token')).toBeNull()
    expect(localStorage.getItem('patient')).toBeNull()
  })
})