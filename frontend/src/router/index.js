import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useStoreStore } from '../stores/store'
import { api } from '../composables/useApi'

const routes = [
  { path: '/', redirect: '/admin/dashboard' },
  {
    path: '/login',
    component: () => import('../layouts/AuthLayout.vue'),
    children: [{ path: '', component: () => import('../views/auth/Login.vue') }],
  },
  {
    path: '/register',
    component: () => import('../layouts/AuthLayout.vue'),
    children: [{ path: '', component: () => import('../views/auth/Register.vue') }],
  },
  {
    path: '/admin',
    component: () => import('../layouts/AdminLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', component: () => import('../views/admin/Dashboard.vue') },
      { path: 'products', component: () => import('../views/admin/Products/Index.vue') },
      { path: 'products/new', component: () => import('../views/admin/Products/New.vue') },
      { path: 'products/:id', component: () => import('../views/admin/Products/Show.vue') },
      { path: 'collections', component: () => import('../views/admin/Collections/Index.vue') },
      { path: 'collections/:id', component: () => import('../views/admin/Collections/Show.vue') },
      { path: 'pages', component: () => import('../views/admin/Pages/Index.vue') },
      { path: 'pages/:id', component: () => import('../views/admin/Pages/Show.vue') },
      { path: 'theme', component: () => import('../views/admin/Theme.vue') },
      { path: 'orders', component: () => import('../views/admin/Orders/Index.vue') },
      { path: 'orders/:id', component: () => import('../views/admin/Orders/Show.vue') },
      { path: 'customers', component: () => import('../views/admin/Customers/Index.vue') },
      { path: 'customers/:id', component: () => import('../views/admin/Customers/Show.vue') },
      { path: 'ai/history', component: () => import('../views/admin/Ai/History.vue') },
      { path: 'settings/general', component: () => import('../views/admin/Settings.vue') },
    ],
  },
  {
    path: '/store/:slug?',
    component: () => import('../layouts/StorefrontLayout.vue'),
    children: [
      { path: '', component: () => import('../views/storefront/Home.vue') },
      { path: 'products/:handle', component: () => import('../views/storefront/ProductDetail.vue') },
      { path: 'cart', component: () => import('../views/storefront/Cart.vue') },
      { path: 'checkout', component: () => import('../views/storefront/Checkout.vue') },
      { path: 'order/success/:orderId', component: () => import('../views/storefront/OrderSuccess.vue') },
      { path: 'pages/:slug', component: () => import('../views/storefront/Page.vue') },
    ],
  },
]

const router = createRouter({ history: createWebHistory(), routes })

router.beforeEach(async (to) => {
  if (to.meta.requiresAuth) {
    const auth = useAuthStore()
    if (!auth.token) return '/login'
    const store = useStoreStore()
    if (!store.available.length) {
      try {
        const { data } = await api.get('/api/auth/me')
        auth.user = data.user
        store.setAvailable(data.stores)
      } catch {
        auth.logout()
        return '/login'
      }
    }
  }
})

export default router
