<template>
  <div>
    <SiteNav />

    <section class="pt-24 pb-12 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading-cn text-4xl md:text-6xl font-bold mb-6">
          <span class="gradient-text">慈善公益</span>
        </h1>
        <p class="text-xl text-slate-300 max-w-3xl mx-auto">
          将 3% 资金用于慈善事业，让商业成功与社会责任并行
        </p>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center mb-16">
          <div>
            <h2 class="font-heading-cn text-3xl font-bold mb-6">
              <span class="gradient-text">慈善基金</span>
            </h2>
            <div class="space-y-4 text-slate-300 leading-relaxed">
              <p>
                我们把每笔投资的 3% 注入慈善基金，用于公益项目与紧急救助，确保价值回馈社会。
              </p>
              <p>
                后续可以对接真实捐赠流水、项目明细与可视化趋势图。
              </p>
            </div>
            <div class="mt-8 grid grid-cols-2 gap-4">
              <div class="bg-slate-800 rounded-xl p-4">
                <div class="text-slate-400 text-sm">当前余额</div>
                <div class="text-2xl font-bold text-red-400 mt-1">$ 0</div>
              </div>
              <div class="bg-slate-800 rounded-xl p-4">
                <div class="text-slate-400 text-sm">累计捐赠</div>
                <div class="text-2xl font-bold text-amber-400 mt-1">$ 0</div>
              </div>
            </div>
          </div>

          <div class="relative">
            <img src="/mzy/resources/charity-hands.png" alt="慈善" class="rounded-2xl shadow-2xl" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 to-transparent rounded-2xl"></div>
          </div>
        </div>

        <div class="text-center mb-12">
          <h2 class="font-heading-cn text-3xl font-bold mb-4">
            <span class="gradient-text">公益行动</span>
          </h2>
          <p class="text-slate-400">展示慈善资金的使用方向（静态示例）</p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
          <div class="donation-card bg-slate-800 rounded-2xl p-6">
            <div class="text-lg font-bold mb-2">教育助学</div>
            <div class="text-slate-400 text-sm">支持贫困地区儿童教育与学习资源。</div>
          </div>
          <div class="donation-card bg-slate-800 rounded-2xl p-6">
            <div class="text-lg font-bold mb-2">医疗救助</div>
            <div class="text-slate-400 text-sm">为困难群体提供紧急医疗援助。</div>
          </div>
          <div class="donation-card bg-slate-800 rounded-2xl p-6">
            <div class="text-lg font-bold mb-2">环境保护</div>
            <div class="text-slate-400 text-sm">参与绿色行动，推动可持续发展。</div>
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
import { useRouter } from 'vue-router'

const router = useRouter()
</script>

<style>
.donation-card {
  transition: all 0.3s ease;
  border: 1px solid rgba(100, 116, 139, 0.3);
}

.donation-card:hover {
  transform: translateY(-6px);
  border-color: var(--color-accent);
  box-shadow: 0 16px 36px rgba(245, 158, 11, 0.12);
}
</style>
