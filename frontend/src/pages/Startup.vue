<template>
  <div>
    <SiteNav />

    <section class="pt-24 pb-12 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading-cn text-4xl md:text-6xl font-bold mb-6">
          <span class="gradient-text">创业平台</span>
        </h1>
        <p class="text-xl text-slate-300 max-w-3xl mx-auto">
          30%创业资金池支持创新项目，让梦想落地生根
        </p>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center mb-16">
          <div>
            <h2 class="font-heading-cn text-3xl font-bold mb-6">
              <span class="gradient-text">创业资金池</span>
            </h2>
            <p class="text-slate-300 leading-relaxed">
              平台将每笔投资的 30% 注入创业池，用于孵化有潜力的创业项目，助力创新想法转化为可持续的商业模式。
            </p>
            <div class="mt-8 grid grid-cols-2 gap-4">
              <div class="bg-slate-800 rounded-xl p-4">
                <div class="text-slate-400 text-sm">当前余额</div>
                <div class="text-2xl font-bold text-blue-400 mt-1">$ 0</div>
              </div>
              <div class="bg-slate-800 rounded-xl p-4">
                <div class="text-slate-400 text-sm">支持项目</div>
                <div class="text-2xl font-bold text-amber-400 mt-1">{{ publicProjects.length }}</div>
              </div>
            </div>
          </div>

          <div class="relative">
            <img src="/mzy/resources/startup-team.png" alt="创业团队" class="rounded-2xl shadow-2xl" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 to-transparent rounded-2xl"></div>
          </div>
        </div>

        <div class="mb-16">
          <div class="text-center mb-8">
            <h2 class="font-heading-cn text-3xl font-bold mb-4">
              <span class="gradient-text">申请创业</span>
            </h2>
            <p class="text-slate-400">提交项目计划书，等待平台审核</p>
          </div>

          <div class="max-w-3xl mx-auto bg-slate-800 rounded-2xl p-6 border border-slate-700">
            <div v-if="!authStore.token" class="text-slate-300">
              <div class="mb-4">登录后才能提交项目申请</div>
              <button
                class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-xl text-base font-medium transition-all"
                type="button"
                @click="router.push('/login')"
              >
                去登录
              </button>
            </div>

            <form v-else class="space-y-4" @submit.prevent="submitProject">
              <div>
                <div class="text-slate-300 text-sm mb-2">项目名称</div>
                <input v-model.trim="form.name" class="input" placeholder="请输入项目名称" />
              </div>
              <div>
                <div class="text-slate-300 text-sm mb-2">项目介绍</div>
                <textarea
                  v-model.trim="form.description"
                  class="input min-h-[120px]"
                  placeholder="请输入项目描述、目标、计划与里程碑等"
                ></textarea>
              </div>
              <div>
                <div class="text-slate-300 text-sm mb-2">计划书文件（可选：pdf/doc/docx/jpg/png）</div>
                <input class="input" type="file" @change="onPlanFileChange" />
              </div>
              <div class="flex flex-wrap gap-3">
                <button
                  class="bg-gradient-to-r from-blue-600 to-amber-500 px-6 py-3 rounded-xl text-base font-medium hover:shadow-lg transition-all disabled:opacity-60"
                  type="submit"
                  :disabled="submitting || !form.name || !form.description"
                >
                  {{ submitting ? '提交中...' : '提交申请' }}
                </button>
                <button
                  class="border border-slate-600 text-slate-200 px-6 py-3 rounded-xl text-base font-medium hover:bg-slate-700 transition-all disabled:opacity-60"
                  type="button"
                  :disabled="submitting"
                  @click="loadMineProjects"
                >
                  刷新我的项目
                </button>
              </div>
              <div v-if="submitMsg" class="text-emerald-300 text-sm">{{ submitMsg }}</div>
              <div v-if="submitErr" class="text-red-300 text-sm">{{ submitErr }}</div>

              <div v-if="mineProjects.length" class="pt-4 border-t border-slate-700">
                <div class="text-slate-200 font-bold mb-3">我的项目</div>
                <div class="grid md:grid-cols-2 gap-4">
                  <div
                    v-for="p in mineProjects"
                    :key="p.id"
                    class="rounded-xl p-4 bg-slate-900/60 border border-slate-700"
                  >
                    <div class="flex items-start justify-between gap-3">
                      <div class="font-bold text-slate-100">{{ p.name }}</div>
                      <button
                        class="text-xs px-3 py-1 rounded-full border border-slate-600 text-slate-200 hover:bg-slate-800"
                        type="button"
                        @click="router.push(`/projects/${p.id}`)"
                      >
                        查看详情
                      </button>
                    </div>
                    <div class="text-slate-400 text-xs mt-1">状态：{{ p.status }}</div>
                    <div class="text-slate-300 text-sm mt-3 line-clamp-3">{{ p.description }}</div>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>

        <div class="text-center mb-12">
          <h2 class="font-heading-cn text-3xl font-bold mb-4">
            <span class="gradient-text">精选项目</span>
          </h2>
          <p class="text-slate-400">展示平台公开的创业项目</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
          <div
            v-for="p in publicProjects"
            :key="p.id"
            class="project-card rounded-2xl p-6 bg-slate-800 cursor-pointer"
            @click="router.push(`/projects/${p.id}`)"
          >
            <div class="flex items-center justify-between mb-4">
              <div class="text-lg font-bold">{{ p.name }}</div>
              <span class="text-xs px-3 py-1 rounded-full bg-blue-600/20 text-blue-300">{{ p.status }}</span>
            </div>
            <div class="text-slate-400 text-sm mb-4 line-clamp-3">{{ p.description }}</div>
            <div class="progress-bar h-2 mb-2">
              <div class="progress-fill h-2" :style="{ width: `${Number(p.progress_percent || 0)}%` }"></div>
            </div>
            <div class="text-slate-400 text-xs">进度 {{ Number(p.progress_percent || 0) }}%</div>
          </div>

          <div v-if="!publicProjects.length" class="text-slate-400">
            暂无公开项目
          </div>
        </div>
      </div>
    </section>

    <SiteFooter />
  </div>
</template>

<script setup>
import SiteFooter from '../components/SiteFooter.vue'
import SiteNav from '../components/SiteNav.vue'
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { request } from '../utils/request'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const publicProjects = ref([])
const mineProjects = ref([])

const form = reactive({
  name: '',
  description: ''
})
const planFile = ref(null)
const submitting = ref(false)
const submitMsg = ref('')
const submitErr = ref('')

const loadPublicProjects = async () => {
  const res = await request.get('/projects/public')
  publicProjects.value = res.items || []
}

const loadMineProjects = async () => {
  if (!authStore.token) return
  const res = await request.get('/projects/mine')
  mineProjects.value = res.items || []
}

const onPlanFileChange = (e) => {
  const file = e?.target?.files?.[0]
  planFile.value = file || null
}

const submitProject = async () => {
  submitMsg.value = ''
  submitErr.value = ''
  submitting.value = true
  try {
    const fd = new FormData()
    fd.append('name', form.name)
    fd.append('description', form.description)
    if (planFile.value) fd.append('plan_file', planFile.value)
    await request.post('/projects', fd)
    submitMsg.value = '提交成功，等待审核'
    form.name = ''
    form.description = ''
    planFile.value = null
    await Promise.all([loadMineProjects(), loadPublicProjects()])
  } catch (e) {
    submitErr.value = e?.message || '提交失败'
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  await loadPublicProjects()
  await loadMineProjects()
})
</script>

<style>
.project-card {
  transition: all 0.3s ease;
  border: 1px solid rgba(100, 116, 139, 0.3);
}

.project-card:hover {
  transform: translateY(-8px);
  border-color: var(--color-accent);
  box-shadow: 0 20px 40px rgba(245, 158, 11, 0.15);
}

.progress-bar {
  background: rgba(100, 116, 139, 0.3);
  border-radius: 10px;
  overflow: hidden;
}

.progress-fill {
  background: linear-gradient(90deg, var(--color-primary) 0%, var(--color-accent) 100%);
  border-radius: 10px;
  transition: width 0.5s ease;
}

.input {
  width: 100%;
  border: 1px solid rgba(100, 116, 139, 0.4);
  background: rgba(15, 23, 42, 0.5);
  border-radius: 12px;
  padding: 12px 14px;
  color: #e2e8f0;
  outline: none;
}

.input:focus {
  border-color: rgba(245, 158, 11, 0.7);
  box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.18);
}
</style>
