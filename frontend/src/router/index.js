import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/', component: () => import('../pages/Landing.vue') },
  { path: '/invest', component: () => import('../pages/Invest.vue') },
  { path: '/startup', component: () => import('../pages/Startup.vue') },
  { path: '/projects/:id', component: () => import('../pages/ProjectDetail.vue') },
  { path: '/charity', component: () => import('../pages/Charity.vue') },
  { path: '/about', component: () => import('../pages/About.vue') },
  { path: '/login', component: () => import('../pages/Login.vue') },
  { path: '/register', component: () => import('../pages/Register.vue') },
  { path: '/dashboard', component: () => import('../pages/Home.vue') },
  { path: '/home', redirect: '/dashboard' }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to) => {
  const authStore = useAuthStore()
  const publicPaths = new Set([
    '/',
    '/invest',
    '/startup',
    '/projects/:id',
    '/charity',
    '/about',
    '/login',
    '/register'
  ])

  const isPublicProjectDetail = /^\/projects\/\d+$/.test(to.path)
  if (!publicPaths.has(to.path) && !isPublicProjectDetail && !authStore.token) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  if ((to.path === '/login' || to.path === '/register') && authStore.token) {
    return '/dashboard'
  }
  return true
})

export default router
