import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import App from '@/App.vue'
import LoginView from '@/views/LoginView.vue'
import ToastContainer from '@/components/ToastContainer.vue'

describe('Component Unit Tests', () => {
  it('App component renders without crashing', () => {
    const wrapper = mount(App, {
      global: {
        plugins: [createPinia()],
        stubs: {
          'router-view': true
        }
      }
    })
    
    expect(wrapper.exists()).toBe(true)
    expect(wrapper.find('.min-h-screen').exists()).toBe(true)
  })

  it('LoginView renders form elements correctly', () => {
    const wrapper = mount(LoginView, {
      global: {
        plugins: [createPinia()],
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
    
    expect(wrapper.find('h1').text()).toBe('System Wyników Badań')
    expect(wrapper.find('form').exists()).toBe(true)
    expect(wrapper.find('input[name="login"]').exists()).toBe(true)
    expect(wrapper.find('input[name="password"]').exists()).toBe(true)
    expect(wrapper.find('button[type="submit"]').exists()).toBe(true)
    
    expect(wrapper.find('label[for="login"]').text()).toBe('Imię i Nazwisko')
    expect(wrapper.find('label[for="password"]').text()).toBe('Data Urodzenia')
  })

  it('LoginView form fields accept input', async () => {
    const wrapper = mount(LoginView, {
      global: {
        plugins: [createPinia()],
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
    
    const loginInput = wrapper.find('input[name="login"]')
    const passwordInput = wrapper.find('input[name="password"]')
    
    await loginInput.setValue('TestUser')
    await passwordInput.setValue('1990-01-01')
    
    expect(loginInput.element.value).toBe('TestUser')
    expect(passwordInput.element.value).toBe('1990-01-01')
  })

  it('ToastContainer renders basic structure', () => {
    const wrapper = mount(ToastContainer, {
      global: {
        plugins: [createPinia()]
      }
    })
    
    expect(wrapper.find('.fixed').exists()).toBe(true)
    expect(wrapper.find('.top-6').exists()).toBe(true)
    expect(wrapper.find('.right-6').exists()).toBe(true)
  })

  it('Form has correct HTML attributes', () => {
    const wrapper = mount(LoginView, {
      global: {
        plugins: [createPinia()],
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
    
    const loginInput = wrapper.find('input[name="login"]')
    const passwordInput = wrapper.find('input[name="password"]')
    const submitButton = wrapper.find('button[type="submit"]')
    
    expect(loginInput.attributes('required')).toBeDefined()
    expect(passwordInput.attributes('required')).toBeDefined()
    expect(loginInput.attributes('autocomplete')).toBe('username')
    expect(passwordInput.attributes('autocomplete')).toBe('current-password')
    
    expect(loginInput.attributes('placeholder')).toContain('AnnaJabłońska')
    expect(passwordInput.attributes('placeholder')).toContain('RRRR')
    
    expect(submitButton.text()).toBe('Zaloguj się')
  })

  it('Help text is displayed correctly', () => {
    const wrapper = mount(LoginView, {
      global: {
        plugins: [createPinia()],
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
    
    expect(wrapper.text()).toContain('bez spacji')
    expect(wrapper.text()).toContain('Format: 12.12.2002')
  })
})