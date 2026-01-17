import { defineStore } from 'pinia'
import { request } from '../utils/request'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('token') || '',
    userInfo: JSON.parse(localStorage.getItem('userInfo') || '{}')
  }),
  actions: {
    async login(email, password) {
      const res = await request.post('/auth/login', { email, password })
      this.token = res.token
      this.userInfo = res.user
      localStorage.setItem('token', res.token)
      localStorage.setItem('userInfo', JSON.stringify(res.user))
      return res
    },
    async register(payload) {
      const res = await request.post('/auth/register', payload)
      return res
    },
    async logout() {
      try {
        await request.post('/auth/logout')
      } catch (_) {
      }
      this.token = ''
      this.userInfo = {}
      localStorage.removeItem('token')
      localStorage.removeItem('userInfo')
    }
  }
})
