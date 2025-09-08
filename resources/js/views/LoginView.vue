<template>
  <div class="min-h-screen bg-gray-50 flex flex-col">
    <main class="flex-grow flex items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
      <div class="w-full max-w-md">
        <div class="bg-white rounded-lg shadow-lg p-6 sm:p-8">
          <div class="text-center mb-6">
            <div class="w-16 h-16 mx-auto mb-4 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center shadow-lg">
              <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
              </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">System Wyników Badań</h1>
            <p class="text-sm text-gray-600">Zaloguj się, aby zobaczyć swoje wyniki</p>
          </div>

          <form class="space-y-5" @submit.prevent="handleSubmit">
            <div>
              <label for="login" class="block text-sm font-medium text-gray-700 mb-1">
                Imię i Nazwisko
              </label>
              <input
                id="login"
                v-model="form.login"
                name="login"
                type="text"
                autocomplete="username"
                required
                class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                placeholder="np. AnnaJabłońska"
                :disabled="isLoading"
              />
              <p class="mt-1 text-xs text-gray-500">
                Wpisz imię i nazwisko razem, bez spacji
              </p>
            </div>

            <div>
              <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                Data Urodzenia
              </label>
              <input
                id="password"
                v-model="form.password"
                name="password"
                type="text"
                autocomplete="current-password"
                required
                class="block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                placeholder="DD.MM.RRRR lub RRRR-MM-DD"
                :disabled="isLoading"
              />
              <p class="mt-1 text-xs text-gray-500">
                Format: 12.12.2002 lub 2002-12-12
              </p>
            </div>

            <button
              type="submit"
              :disabled="isLoading"
              class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed transition duration-200"
            >
              <span v-if="!isLoading">Zaloguj się</span>
              <span v-else class="flex items-center">
                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Logowanie...
              </span>
            </button>
          </form>

        </div>
      </div>
    </main>

    <footer class="bg-gray-800 text-gray-300">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex flex-col sm:flex-row justify-between items-center space-y-4 sm:space-y-0">
          <div class="text-center sm:text-left">
            <p class="text-sm">&copy; 2025 System Wyników Badań Medycznych</p>
            <p class="text-xs text-gray-400 mt-1">Wszystkie prawa zastrzeżone</p>
          </div>
          <div></div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useToast } from '../composables/useToast'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const { error, success, warning, info } = useToast()

const isLoading = ref(false)

const form = reactive({
  login: '',
  password: ''
})

const formatDateForApi = (dateString) => {
  if (!dateString) return ''
  
  const dotPattern = /^(\d{1,2})\.(\d{1,2})\.(\d{4})$/
  const dotMatch = dateString.match(dotPattern)
  if (dotMatch) {
    const [, day, month, year] = dotMatch
    return `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`
  }
  
  const dashPattern = /^\d{4}-\d{2}-\d{2}$/
  if (dashPattern.test(dateString)) {
    return dateString
  }
  
  return dateString
}

const handleSubmit = async () => {
  if (!form.login || !form.password) {
    error('Wypełnij wszystkie pola')
    return
  }

  isLoading.value = true

  try {
    const formattedPassword = formatDateForApi(form.password)
    
    const result = await authStore.login({
      login: form.login.trim(),
      password: formattedPassword
    })

    if (result.success) {
      success('Zalogowano pomyślnie!')
      info('Ładowanie wyników badań...')
      const redirectPath = route.query.redirect || '/results'
      router.push(redirectPath)
    } else {
      error(result.message || 'Nieprawidłowe dane logowania')
    }
  } catch (err) {
    let errorMessage = 'Nieprawidłowe dane logowania'
    
    if (err.response?.data?.message) {
      errorMessage = err.response.data.message
    } else if (err.response?.data?.error) {
      errorMessage = err.response.data.error
    } else if (err.message) {
      errorMessage = err.message
    }
    
    error(errorMessage)
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  if (authStore.isAuthenticated) {
    const redirectPath = route?.query?.redirect || '/results'
    router?.push(redirectPath)
    return
  }

  if (route?.query?.expired === 'true') {
    warning('Twoja sesja wygasła. Zaloguj się ponownie.')
  }
})
</script>

<style scoped>
@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.animate-spin {
  animation: spin 1s linear infinite;
}
</style>