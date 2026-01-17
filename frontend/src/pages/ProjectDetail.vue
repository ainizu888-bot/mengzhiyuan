<template>
  <div>
    <SiteNav />

    <section class="pt-24 pb-12 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div v-if="loading" class="text-slate-200">加载中...</div>
        <div v-else-if="error" class="text-red-300">{{ error }}</div>
        <div v-else-if="project">
          <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
              <h1 class="font-heading-cn text-3xl font-bold text-white">{{ project.name }}</h1>
              <div class="text-slate-300 text-sm mt-2">状态：{{ project.status }}</div>
            </div>
            <div class="rounded-xl bg-slate-800/70 border border-slate-700 px-4 py-3 min-w-[220px]">
              <div class="text-slate-400 text-xs">进度</div>
              <div class="text-white text-2xl font-bold mt-1">{{ Number(project.progress_percent || 0) }}%</div>
              <div class="progress-bar h-2 mt-3">
                <div class="progress-fill h-2" :style="{ width: `${Number(project.progress_percent || 0)}%` }"></div>
              </div>
            </div>
          </div>

          <div class="mt-8 grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-slate-800 rounded-2xl p-6 border border-slate-700">
              <div class="text-slate-200 font-bold mb-3">项目介绍</div>
              <div class="text-slate-300 leading-relaxed whitespace-pre-wrap">{{ project.description }}</div>
            </div>

            <div class="bg-slate-800 rounded-2xl p-6 border border-slate-700">
              <div class="text-slate-200 font-bold mb-3">项目信息</div>
              <div class="text-slate-300 text-sm space-y-2">
                <div>审核额度：{{ project.approved_amount }}</div>
                <div>预投金额：{{ project.pre_invested_amount }}</div>
                <div>可预投余额：{{ remainingAmount }}</div>
                <div>是否公开：{{ project.public_visible ? '是' : '否' }}</div>
                <div>创建时间：{{ project.created_at }}</div>
              </div>
              <div class="mt-4">
                <a
                  v-if="project.plan_file"
                  class="inline-flex items-center justify-center bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-xl text-sm font-medium transition-all"
                  :href="planFileUrl"
                  target="_blank"
                  rel="noreferrer"
                >
                  查看计划书
                </a>
                <div v-else class="text-slate-400 text-sm">未上传计划书</div>
              </div>

              <div class="mt-6 border-t border-slate-700 pt-5">
                <div class="text-slate-200 font-bold mb-3">投资说明</div>
                <div class="text-slate-400 text-sm">本页面仅用于项目介绍与信息展示，不提供投资操作入口。</div>
              </div>
            </div>
          </div>

          <div class="mt-8 bg-slate-800 rounded-2xl p-6 border border-slate-700">
            <div class="text-slate-200 font-bold mb-3">里程碑</div>
            <div v-if="milestones.length" class="grid md:grid-cols-2 gap-4">
              <div v-for="(m, idx) in milestones" :key="idx" class="rounded-xl p-4 bg-slate-900/60 border border-slate-700">
                <div class="text-slate-100 font-bold">{{ m.title || `里程碑 ${idx + 1}` }}</div>
                <div v-if="m.date" class="text-slate-400 text-xs mt-1">{{ m.date }}</div>
                <div v-if="m.content" class="text-slate-300 text-sm mt-3 whitespace-pre-wrap">{{ m.content }}</div>
                <div v-if="m.status" class="text-slate-400 text-xs mt-3">状态：{{ m.status }}</div>
              </div>
            </div>
            <div v-else class="text-slate-400 text-sm">暂无里程碑</div>
          </div>

          <div class="mt-8">
            <button
              class="border border-slate-600 text-slate-200 px-5 py-3 rounded-xl text-base font-medium hover:bg-slate-800 transition-all"
              type="button"
              @click="router.back()"
            >
              返回
            </button>
          </div>
        </div>
      </div>
    </section>

    <SiteFooter />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { request } from '../utils/request'
import SiteFooter from '../components/SiteFooter.vue'
import SiteNav from '../components/SiteNav.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const error = ref('')
const project = ref(null)

const loadProject = async () => {
  loading.value = true
  error.value = ''
  try {
    const id = route.params.id
    const res = await request.get(`/projects/${id}`)
    project.value = res.project
  } catch (e) {
    error.value = e?.message || '加载失败'
  } finally {
    loading.value = false
  }
}

const milestones = computed(() => {
  const raw = project.value?.milestones_json
  if (Array.isArray(raw)) return raw
  return []
})

const remainingAmount = computed(() => {
  const approved = Number(project.value?.approved_amount || 0)
  const invested = Number(project.value?.pre_invested_amount || 0)
  const rem = approved - invested
  if (!Number.isFinite(rem)) return '-'
  return rem.toFixed(2)
})

const planFileUrl = computed(() => {
  const p = project.value?.plan_file
  if (!p) return ''
  const apiBase = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'
  const origin = String(apiBase).replace(/\/api\/?$/, '')
  return `${origin}/storage/${p}`
})

onMounted(loadProject)
</script>

<style>
.progress-bar {
  background: rgba(100, 116, 139, 0.2);
  border-radius: 10px;
  overflow: hidden;
}

.progress-fill {
  background: linear-gradient(90deg, var(--color-primary) 0%, var(--color-accent) 100%);
  border-radius: 10px;
  transition: width 0.5s ease;
}
</style>
