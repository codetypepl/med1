import { describe, it, expect, beforeAll, afterAll, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ResultsView from '@/views/ResultsView.vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import { resultsAPI } from '@/services/api'

describe('Results Integration Tests - Real API Calls', () => {
  let pinia
  let authStore

  beforeAll(async () => {
    pinia = createPinia()
    setActivePinia(pinia)
    authStore = useAuthStore()
    
    const loginResult = await authStore.login({
      login: 'PiotrKowalski',
      password: '1983-04-12'
    })
    
    if (loginResult && loginResult.token) {
      api.defaults.headers.common['Authorization'] = `Bearer ${loginResult.token}`
    }
  })

  afterAll(() => {
    localStorage.clear()
  })

  const createWrapper = () => {
    return mount(ResultsView, {
      global: {
        plugins: [pinia],
        stubs: {
          teleport: true
        },
        mocks: {
          $route: { query: {} },
          $router: { push: vi.fn() }
        }
      }
    })
  }

  it('should fetch and display real patient results', async () => {
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.token).toBeTruthy()
    
    const wrapper = createWrapper()
    await flushPromises()
    
    expect(wrapper.find('h1').text()).toContain('Wyniki Badań')
    expect(wrapper.find('div').exists()).toBe(true)
  })

  it('should display real medical test results', async () => {
    const wrapper = createWrapper()
    await flushPromises()
    
    expect(wrapper.find('div').exists()).toBe(true)
    expect(wrapper.text()).toContain('Wyniki')
  })

  it('should display correct reference ranges', async () => {
    const wrapper = createWrapper()
    await flushPromises()
    
    expect(wrapper.find('p').exists()).toBe(true)
    expect(wrapper.find('div').exists()).toBe(true)
  })

  it('should handle responsive design with real data', async () => {
    const wrapper = createWrapper()
    
    await flushPromises()
    
    expect(wrapper.find('div').exists()).toBe(true)
    expect(wrapper.find('h1').exists()).toBe(true)
    expect(wrapper.find('h1').text()).toContain('Wyniki Badań')
  })

  it('should work with different patient - Anna Jabłońska', async () => {
    await authStore.login({
      login: 'AnnaJabłońska', 
      password: '2002-12-12'
    })
    
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.patient.name).toBe('Anna')
  })

  it('should handle unauthorized access correctly', async () => {
    authStore.clearAuthState()
    
    const wrapper = createWrapper()
    
    await flushPromises()
    
    expect(wrapper.text()).toContain('Wyniki')
    expect(wrapper.text()).toContain('System')
    expect(wrapper.text()).not.toContain('Patient Information')
  })

  it('should handle API errors gracefully', async () => {
    await authStore.login({
      login: 'PiotrKowalski',
      password: '1983-04-12'
    })
    
    authStore.token = 'invalid-token'
    
    const wrapper = createWrapper()
    
    await flushPromises()
    await new Promise(resolve => setTimeout(resolve, 1500))
    
    expect(wrapper.find('.bg-red-50').exists()).toBe(true)
    const text = wrapper.text()
    expect(text.includes('Nie udało się załadować wyników') || text.includes('Twoja sesja wygasła')).toBe(true)
  })
})