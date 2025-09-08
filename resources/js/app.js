
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import router from './router'
import App from './App.vue'
import { setupAxios } from './services/api'
import { setupGlobalErrorHandler } from './utils/errorHandler'

import '../css/app.css'

function initializeApp() {
    const app = createApp(App)
    const pinia = createPinia()
    
    app.use(pinia)
    app.use(router)
    
    setupGlobalErrorHandler(app)
    setupAxios()
    
    app.config.globalProperties.$appConfig = window.App
    app.config.errorHandler = (err, vm, info) => {
        
        if (window.App?.env === 'production') {
        }
    }
    
    if (window.App?.env !== 'production') {
        app.config.performance = true
        window.app = app
    }
    
    return app
}

function mountApp() {
    const app = initializeApp()
    
    const loader = document.getElementById('initial-loader')
    if (loader) {
        loader.style.display = 'none'
    }
    
    app.mount('#app')
    
}

document.addEventListener('DOMContentLoaded', mountApp)

window.addEventListener('popstate', () => {
    
})