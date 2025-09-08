<template>
  <div class="min-h-screen bg-gray-50 flex flex-col">
    <header class="bg-white shadow-sm border-b border-gray-200">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
          <div class="flex items-center">
            <h1 class="text-lg sm:text-xl font-semibold text-gray-900">Wyniki Badań</h1>
          </div>
          <div class="flex items-center space-x-2 sm:space-x-4">
            <span class="text-sm text-gray-600 hidden sm:inline">
              {{ patientData?.patient?.name }} {{ patientData?.patient?.surname }}
            </span>
            <button 
              @click="handleLogout"
              class="px-3 py-1.5 sm:px-4 sm:py-2 bg-red-600 hover:bg-red-700 text-white text-sm rounded-lg transition duration-200"
            >
              Wyloguj
            </button>
          </div>
        </div>
      </div>
    </header>

    <main class="flex-grow">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 lg:py-10">
        <div v-if="loading" class="text-center py-12">
          <div class="spinner mx-auto mb-4"></div>
          <p class="text-gray-600">Ładowanie wyników...</p>
        </div>

        <div v-else-if="errorMessage" class="bg-red-50 border border-red-200 rounded-xl p-4">
          <div class="flex">
            <svg class="w-5 h-5 text-red-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <div class="ml-3">
              <p class="text-sm text-red-800">{{ errorMessage }}</p>
            </div>
          </div>
        </div>

        <div v-else-if="patientData && patientData.patient">
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-4 sm:px-6 py-4">
              <h2 class="text-white font-semibold text-lg">Dane Pacjenta</h2>
            </div>
            <div class="p-4 sm:p-6">
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                  <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Imię i Nazwisko</div>
                  <div class="text-sm font-medium text-gray-900">
                    {{ patientData.patient?.name || 'N/A' }} {{ patientData.patient?.surname || 'N/A' }}
                  </div>
                </div>
                <div>
                  <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">ID Pacjenta</div>
                  <div class="text-sm font-medium text-gray-900">{{ patientData.patient?.id || 'N/A' }}</div>
                </div>
                <div>
                  <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Płeć</div>
                  <div class="text-sm font-medium text-gray-900">
                    {{ patientData.patient?.sex === 'm' ? 'Mężczyzna' : (patientData.patient?.sex === 'f' ? 'Kobieta' : 'N/A') }}
                  </div>
                </div>
                <div>
                  <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Data Urodzenia</div>
                  <div class="text-sm font-medium text-gray-900">{{ formatDate(patientData.patient?.birthDate) || 'N/A' }}</div>
                </div>
              </div>
            </div>
          </div>

          <div v-if="patientData?.orders && patientData.orders.length > 0" class="space-y-6">
            <div v-for="order in patientData.orders" :key="order?.orderId || 'unknown'" 
                 class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
              <div class="bg-gray-50 px-4 sm:px-6 py-3 border-b border-gray-200">
                <h3 class="text-sm font-semibold text-gray-900">Zlecenie #{{ order?.orderId || 'Nieznane' }}</h3>
              </div>
              
              <div v-if="order?.results && order.results.length > 0" class="p-4 sm:p-6">
                <div class="block sm:hidden space-y-3">
                  <div 
                    v-for="result in order?.results || []" 
                    :key="`${order?.orderId}-${result?.name}`"
                    class="bg-white rounded-lg p-4 border border-gray-200 shadow-sm"
                  >
                    <div class="font-semibold text-gray-900 mb-3">{{ result?.name || 'N/A' }}</div>
                    <div class="space-y-2">
                      <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Wartość:</span>
                        <span class="text-sm font-bold text-gray-900">{{ result?.value || 'N/A' }}</span>
                      </div>
                      <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">Zakres ref.:</span>
                        <span class="text-sm text-gray-700">{{ result?.reference || 'N/A' }}</span>
                      </div>
                    </div>
                  </div>
                </div>
                
                <div class="hidden sm:block overflow-x-auto">
                  <table class="min-w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                      <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                          Nazwa Badania
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">
                          Wartość
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">
                          Zakres Referencyjny
                        </th>
                      </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                      <tr v-for="(result, index) in order?.results || []" 
                          :key="`${order?.orderId}-${result?.name}`"
                          :class="index % 2 === 0 ? 'bg-white' : 'bg-gray-50/50'"
                          class="hover:bg-blue-50/30 transition-colors">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 whitespace-nowrap">
                          {{ result?.name || 'N/A' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-center font-semibold text-gray-900 whitespace-nowrap">
                          {{ result?.value || 'N/A' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-center text-gray-600 whitespace-nowrap">
                          {{ result?.reference || 'N/A' }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
              
              <div v-else class="text-center py-8 text-gray-500">
                Brak wyników badań dla tego zlecenia.
              </div>
            </div>
          </div>
          
          <div v-else class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-2">Brak Wyników Badań</h3>
            <p class="text-gray-500">
              Obecnie brak dostępnych wyników badań dla Twojego konta.
            </p>
          </div>
        </div>
      </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 mt-auto">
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
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'
import { resultsAPI } from '../services/api'
import { useToast } from '../composables/useToast'

const authStore = useAuthStore()
const router = useRouter()
const { success, error, info } = useToast()

const loading = ref(true)
const errorMessage = ref('')
const patientData = ref(null)

const formatDate = (dateString) => {
  if (!dateString) return null
  const [year, month, day] = dateString.split('-')
  return `${day}.${month}.${year}`
}

const handleLogout = async () => {
  authStore.clearAuthState()
  success('Zostałeś wylogowany')
  router.push('/login')
}

const fetchResults = async () => {
  try {
    loading.value = true
    errorMessage.value = ''
    
    const response = await resultsAPI.getResults()
    patientData.value = response.data
  } catch (err) {
    if (err.response?.status === 401) {
      errorMessage.value = 'Twoja sesja wygasła. Zaloguj się ponownie.'
      setTimeout(() => {
        router?.push('/login')
      }, 2000)
    } else if (err.response?.data?.message) {
      errorMessage.value = err.response.data.message
    } else {
      errorMessage.value = 'Nie udało się załadować wyników badań. Spróbuj ponownie.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  if (!authStore.isAuthenticated) {
    router?.push('/login')
    return
  }
  
  fetchResults()
})
</script>

<style scoped>
.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e5e7eb;
  border-top: 3px solid #3b82f6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>