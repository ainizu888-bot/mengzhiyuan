<template>
  <div>
    <SiteNav />

    <section class="pt-24 pb-12 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading-cn text-4xl md:text-6xl font-bold mb-6">
          <span class="gradient-text">投资中心</span>
        </h1>
        <p class="text-xl text-slate-300 max-w-3xl mx-auto">
          创新的七级分润机制，让每一笔投资都能获得公平透明的收益分配
        </p>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
          <h2 class="font-heading-cn text-3xl font-bold mb-4">
            <span class="gradient-text">投资收益计算器</span>
          </h2>
          <p class="text-slate-400">本页面为静态展示内容（无交互）</p>
        </div>

        <div v-if="loading" class="text-slate-300 text-center">加载中...</div>
        <div v-else class="grid lg:grid-cols-3 gap-8">
          <div class="lg:col-span-1">
            <div class="calculator-card rounded-2xl p-8">
              <h3 class="text-xl font-bold mb-6">{{ page.title || '投资中心' }}</h3>
              <div v-if="page.description" class="text-slate-300 mb-6">{{ page.description }}</div>

              <div class="space-y-4">
                <div class="flex justify-between p-3 bg-slate-800 rounded-lg">
                  <span class="text-slate-400">平台预留 (10%)</span>
                  <span class="font-bold text-green-400">$ -</span>
                </div>
                <div class="flex justify-between p-3 bg-slate-800 rounded-lg">
                  <span class="text-slate-400">创业池 (30%)</span>
                  <span class="font-bold text-blue-400">$ -</span>
                </div>
                <div class="flex justify-between p-3 bg-slate-800 rounded-lg">
                  <span class="text-slate-400">慈善池 (3%)</span>
                  <span class="font-bold text-red-400">$ -</span>
                </div>
                <div class="flex justify-between p-3 bg-amber-500/20 rounded-lg border border-amber-500/30">
                  <span class="text-amber-400">七级分润池 (57%)</span>
                  <span class="font-bold text-amber-400">$ -</span>
                </div>
              </div>
            </div>
          </div>

          <div class="lg:col-span-2">
            <div v-if="heroUrl" class="chart-container mb-6">
              <div class="text-lg font-bold mb-3">展示图片</div>
              <img :src="heroUrl" class="rounded-xl border border-slate-700 w-full" alt="投资展示" />
            </div>

            <div class="chart-container">
              <div class="text-lg font-bold mb-4">内容说明</div>
              <div v-if="blocks.length" class="grid md:grid-cols-2 gap-6">
                <div v-for="(b, idx) in blocks" :key="idx" class="level-card rounded-2xl p-6 bg-slate-800">
                  <div v-if="b.title" class="text-lg font-bold mb-3">{{ b.title }}</div>
                  <div v-if="b.type === 'image' && b.image" class="mb-3">
                    <img :src="blockImageUrl(b.image)" class="rounded-xl border border-slate-700 w-full" alt="内容图片" />
                  </div>
                  <div v-if="b.text" class="text-slate-300 text-sm whitespace-pre-wrap">{{ b.text }}</div>
                </div>
              </div>
              <div v-else class="text-slate-400 text-sm">暂无已发布内容</div>
            </div>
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
import { computed, onMounted, ref } from 'vue'
import { request } from '../utils/request'

const page = ref({ title: '投资中心', description: '', hero_image: null, blocks: [] })
const loading = ref(true)

const blocks = computed(() => {
  const list = Array.isArray(page.value?.blocks) ? page.value.blocks : []
  return [...list].sort((a, b) => Number(a?.order || 0) - Number(b?.order || 0))
})

const heroUrl = computed(() => {
  const p = page.value?.hero_image
  if (!p) return ''
  return blockImageUrl(p)
})

const blockImageUrl = (p) => {
  if (!p) return ''
  const apiBase = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'
  const origin = String(apiBase).replace(/\/api\/?$/, '')
  return `${origin}/storage/${String(p).replace(/^\/+/, '')}`
}

const loadPage = async () => {
  loading.value = true
  try {
    page.value = await request.get('/invest-page')
  } finally {
    loading.value = false
  }
}

onMounted(loadPage)
</script>

<style>
.calculator-card {
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(245, 158, 11, 0.1) 100%);
  border: 1px solid rgba(59, 130, 246, 0.2);
}

.level-card {
  transition: all 0.3s ease;
  border: 1px solid rgba(100, 116, 139, 0.3);
}

.level-card:hover {
  transform: translateY(-4px);
  border-color: var(--color-accent);
  box-shadow: 0 10px 30px rgba(245, 158, 11, 0.2);
}

.chart-container {
  background: rgba(15, 23, 42, 0.8);
  border-radius: 16px;
  padding: 24px;
  border: 1px solid rgba(100, 116, 139, 0.2);
}
</style>
