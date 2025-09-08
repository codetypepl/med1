
import axios from 'axios'

const api = axios.create({
  baseURL: window.App?.api?.baseUrl || '/api',
  timeout: window.App?.api?.timeout || 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest'
  }
})

api.interceptors.request.use(
  (config) => {
    const csrfToken = window.App?.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    if (csrfToken) {
      config.headers['X-CSRF-TOKEN'] = csrfToken
    }

    config.metadata = { startTime: Date.now() }


    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

api.interceptors.response.use(
  (response) => {
    const duration = Date.now() - response.config.metadata.startTime


    if (duration > 5000) {
    }

    return response
  },
  async (error) => {
    const config = error.config
    const duration = config?.metadata ? Date.now() - config.metadata.startTime : 0


    if (error.response) {
      const status = error.response.status
      const data = error.response.data

      switch (status) {
        case 401:
          
          if (!window.location.pathname.includes('/login') && !window.location.href.includes('localhost:8000')) {
            window.location.href = '/login?expired=true'
          }
          break

        case 403:
          break

        case 404:
          break

        case 422:
          break

        case 429:
          
          if (!config._retryCount) {
            config._retryCount = 0
          }
          
          if (config._retryCount < 3) {
            config._retryCount += 1
            const delay = Math.pow(2, config._retryCount) * 1000
            
            await new Promise(resolve => setTimeout(resolve, delay))
            return api.request(config)
          }
          break

        case 500:
        case 502:
        case 503:
        case 504:
          
          if (!config._retryCount) {
            config._retryCount = 0
          }
          
          if (config._retryCount < 3) {
            config._retryCount += 1
            const delay = Math.pow(2, config._retryCount) * 1000
            
            await new Promise(resolve => setTimeout(resolve, delay))
            return api.request(config)
          }
          break
      }
    } else if (error.code === 'ECONNABORTED') {
    } else if (error.message === 'Network Error') {
    }

    return Promise.reject(error)
  }
)

export const setupAxios = () => {
  const tokenKey = `${window.App?.security?.tokenStorageKey || 'medical_results'}_token`
  const storedToken = localStorage.getItem(tokenKey)
  
  if (storedToken) {
    api.defaults.headers.common['Authorization'] = `Bearer ${storedToken}`
  }

}


export const authAPI = {
  async login(credentials) {
    return api.post('/login', credentials)
  },

  async refreshToken() {
    return api.post('/auth/refresh')
  },

  async logout() {
    return api.post('/auth/logout')
  },

  async getStats(hours = 24) {
    return api.get('/auth/stats', { params: { hours } })
  }
}

export const resultsAPI = {
  async getResults() {
    return api.get('/results')
  },

  async getSummary() {
    return api.get('/results/summary')
  }
}

export const systemAPI = {
  async getHealth() {
    return api.get('/health')
  },

  async getDocs() {
    return api.get('/docs')
  },

  async getSystemInfo() {
    return api.get('/admin/system/info')
  }
}

export const apiMethods = {
  async get(url, config = {}) {
    return api.get(url, config)
  },

  async post(url, data = {}, config = {}) {
    return api.post(url, data, config)
  },

  async put(url, data = {}, config = {}) {
    return api.put(url, data, config)
  },

  async delete(url, config = {}) {
    return api.delete(url, config)
  }
}

export const apiUtils = {
  getErrorMessage(error) {
    if (error.response?.data?.message) {
      return error.response.data.message
    }
    if (error.response?.data?.error) {
      return error.response.data.error
    }
    if (error.message) {
      return error.message
    }
    return 'An unexpected error occurred'
  },

  isValidationError(error) {
    return error.response?.status === 422
  },

  getValidationErrors(error) {
    return error.response?.data?.errors || {}
  },

  isAuthError(error) {
    return error.response?.status === 401
  },

  isNetworkError(error) {
    return !error.response && error.message === 'Network Error'
  }
}

export default api