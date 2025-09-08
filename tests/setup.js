import { vi } from 'vitest'

const localStorageData = {}
const localStorageMock = {
  getItem: vi.fn((key) => localStorageData[key] || null),
  setItem: vi.fn((key, value) => { localStorageData[key] = value }),
  removeItem: vi.fn((key) => { delete localStorageData[key] }),
  clear: vi.fn(() => { 
    Object.keys(localStorageData).forEach(key => delete localStorageData[key]) 
  }),
}

global.localStorage = localStorageMock

Object.defineProperty(window, 'location', {
  value: {
    href: 'http://localhost:8000',
    pathname: '/',
    search: '',
    hash: '',
    reload: vi.fn(),
    assign: vi.fn(),
    replace: vi.fn(),
  },
  writable: true,
})

global.window = global.window || {}
global.window.App = {
  api: {
    baseUrl: 'http://127.0.0.1:8000/api'
  }
}

global.console = {
  ...console,
  log: vi.fn(),
  error: vi.fn(),
  warn: vi.fn(),
  info: vi.fn(),
}

global.$route = {
  query: {},
  params: {},
  path: '/',
  name: null
}

global.$router = {
  push: vi.fn(),
  replace: vi.fn(),
  go: vi.fn(),
  back: vi.fn(),
  forward: vi.fn()
}