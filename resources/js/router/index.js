import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  {
    path: '/',
    redirect: '/login'
  },
  {
    path: '/login',
    name: 'Login',
    component: () => import('../views/LoginView.vue')
  },
  {
    path: '/results',
    name: 'Results',
    component: () => import('../views/ResultsView.vue'),
    meta: {
      requiresAuth: true
    }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/login'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  
  if (to.meta.requiresAuth) {
    if (!authStore.isAuthenticated) {
      await authStore.checkStoredAuth()
      
      if (!authStore.isAuthenticated) {
        return next({
          path: '/login',
          query: { redirect: to.fullPath }
        })
      }
    }
  }
  
  if (to.path === '/login' && authStore.isAuthenticated) {
    const redirectPath = to.query.redirect || '/results'
    return next(redirectPath)
  }
  
  next()
})

export default router