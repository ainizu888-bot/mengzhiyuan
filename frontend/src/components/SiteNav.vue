<template>
  <nav class="fixed top-0 left-0 right-0 z-50 bg-slate-900/90 backdrop-blur-md border-b border-slate-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <router-link to="/" class="flex items-center space-x-3">
          <img src="/mzy/resources/logo.png" alt="梦之源" class="h-10 w-10" />
          <span class="font-heading-cn text-xl font-bold gradient-text">梦之源</span>
        </router-link>

        <div class="hidden md:flex items-center space-x-8">
          <router-link
            v-for="link in links"
            :key="link.to"
            :to="link.to"
            :class="['nav-link text-sm font-medium hover:text-amber-400', isActive(link.to) ? 'active' : '']"
          >
            {{ link.label }}
          </router-link>
        </div>

        <div class="flex items-center space-x-4">
          <template v-if="isLoggedIn">
            <button
              class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors"
              type="button"
              @click="router.push('/dashboard')"
            >
              {{ userName }}
            </button>
            <button
              class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors"
              type="button"
              @click="onLogout"
            >
              退出登录
            </button>
          </template>
          <template v-else>
            <button
              class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors"
              type="button"
              @click="router.push('/login')"
            >
              登录
            </button>
            <button
              class="bg-amber-500 hover:bg-amber-600 px-4 py-2 rounded-lg text-sm font-medium transition-colors"
              type="button"
              @click="router.push('/register')"
            >
              注册
            </button>
          </template>
        </div>
      </div>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const links = [
  { to: '/', label: '首页' },
  { to: '/invest', label: '投资中心' },
  { to: '/startup', label: '创业平台' },
  { to: '/charity', label: '慈善公益' },
  { to: '/about', label: '关于我们' }
]

const isActive = (to) => route.path === to
const isLoggedIn = computed(() => Boolean(authStore.token))
const userName = computed(() => authStore.userInfo?.name || '用户中心')

const onLogout = async () => {
  await authStore.logout()
  router.replace('/')
}
</script>
