<template>
  <div class="page">
    <h2>登录</h2>
    <form @submit.prevent="onSubmit">
      <input v-model="email" placeholder="邮箱" />
      <input v-model="password" type="password" placeholder="密码" />
      <button type="submit">登录</button>
    </form>
    <p v-if="error" class="error">{{ error }}</p>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const email = ref('')
const password = ref('')
const error = ref('')

const onSubmit = async () => {
  error.value = ''
  try {
    await authStore.login(email.value, password.value)
    router.replace(route.query.redirect || '/dashboard')
  } catch (e) {
    error.value = e?.message || '登录失败'
  }
}
</script>

<style scoped>
.page {
  padding: 24px;
  max-width: 420px;
  margin: 0 auto;
}
.error {
  color: #d32f2f;
}
input {
  width: 100%;
  padding: 10px;
  margin: 8px 0;
}
button {
  width: 100%;
  padding: 10px;
}
</style>
