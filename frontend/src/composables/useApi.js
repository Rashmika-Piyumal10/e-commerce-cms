import axios from 'axios'
import { useAuthStore } from '../stores/auth'
import { useStoreStore } from '../stores/store'
import router from '../router'

const baseURL = import.meta.env.VITE_API_URL || 'http://localhost:8000'

const client = axios.create({
  baseURL,
  withCredentials: false,
})

client.interceptors.request.use((config) => {
  const auth = useAuthStore()
  const store = useStoreStore()
  if (auth.token) config.headers.Authorization = `Bearer ${auth.token}`
  if (store.currentSlug) config.headers['X-Store-Slug'] = store.currentSlug
  config.headers.Accept = 'application/json'
  return config
})

client.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401) {
      const auth = useAuthStore()
      auth.logout()
      router.push('/login')
    }
    return Promise.reject(err)
  },
)

export function useApi() {
  return client
}

export { client as api }
