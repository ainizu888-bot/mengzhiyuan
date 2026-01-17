<template>
  <div class="page">
    <h2>注册</h2>
    <form @submit.prevent="onSubmit">
      <input v-model="name" placeholder="姓名" autocomplete="name" />
      <input v-model="email" placeholder="邮箱" autocomplete="email" />
      <input v-model="inviteCode" placeholder="邀请码" autocomplete="off" />
      <input v-model="password" type="password" placeholder="密码" autocomplete="new-password" />
      <button type="submit" :disabled="loading">{{ loading ? '提交中...' : '注册' }}</button>
    </form>
    <p v-if="error" class="error">{{ error }}</p>
    <p v-if="success" class="success">{{ success }}</p>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const name = ref('')
const email = ref('')
const password = ref('')
const inviteCode = ref(String(route.query.invite_code || 'PLATFORM001'))
const error = ref('')
const success = ref('')
const loading = ref(false)

const onSubmit = async () => {
  error.value = ''
  success.value = ''
  loading.value = true
  try {
    await authStore.register({
      name: name.value,
      email: email.value,
      password: password.value,
      invite_code: inviteCode.value
    })
    success.value = '注册成功，请登录'
    setTimeout(() => router.replace('/login'), 600)
  } catch (e) {
    error.value = e?.message || '注册失败'
  } finally {
    loading.value = false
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
.success {
  color: #2e7d32;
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
button:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}
</style>
