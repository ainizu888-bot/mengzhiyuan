<template>
  <div>
    <SiteNav />

    <section class="relative min-h-screen flex items-center justify-center overflow-hidden" style="margin-top: 64px;">
      <div class="absolute inset-0 hero-bg">
        <img src="/mzy/resources/hero-main.png" alt="Background" class="w-full h-full object-cover opacity-30" />
      </div>

      <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="floating-element">
          <h1 class="font-heading-cn text-5xl md:text-7xl font-bold mb-6">
            <span class="gradient-text">梦之源</span><br />
            <span class="text-white">创业投资平台</span>
          </h1>

          <div class="text-xl md:text-2xl text-slate-300 mb-8 max-w-3xl mx-auto">
            <span ref="typedEl"></span>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-4 justify-center mb-12">
          <button
            class="bg-blue-600 hover:bg-blue-700 px-8 py-4 rounded-xl text-lg font-medium transition-all pulse-glow"
            type="button"
            @click="router.push('/invest')"
          >
            立即投资
          </button>
          <button
            class="border-2 border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white px-8 py-4 rounded-xl text-lg font-medium transition-all"
            type="button"
            @click="router.push('/startup')"
          >
            申请创业
          </button>
        </div>

        <div ref="statsContainer" class="grid grid-cols-2 md:grid-cols-4 gap-8 max-w-4xl mx-auto">
          <div v-for="item in stats" :key="item.label" class="text-center">
            <div class="stats-counter">{{ item.value.toLocaleString() }}</div>
            <div class="text-slate-400 text-sm">{{ item.label }}</div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-20 bg-slate-800/50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
          <h2 class="font-heading-cn text-4xl font-bold mb-4">
            <span class="gradient-text">平台特色</span>
          </h2>
          <p class="text-xl text-slate-400 max-w-3xl mx-auto">
            创新的投资分润机制，透明的资金管理，专业的项目孵化
          </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
          <div class="card-hover bg-slate-800 rounded-2xl p-8 text-center">
            <div class="feature-icon">
              <span>📊</span>
            </div>
            <h3 class="font-heading-cn text-2xl font-bold mb-4">七级分润机制</h3>
            <p class="text-slate-400 leading-relaxed">
              创新的20%/8%/8%/6%/5%/5%/5%七级分润体系，让每一位投资者都能享受到公平的收益分配，总计57%的投资收益回馈社区。
            </p>
            <div class="mt-6">
              <span class="text-3xl font-bold text-amber-400">57%</span>
              <span class="text-slate-400 ml-2">分润比例</span>
            </div>
          </div>

          <div class="card-hover bg-slate-800 rounded-2xl p-8 text-center">
            <div class="feature-icon">
              <span>🚀</span>
            </div>
            <h3 class="font-heading-cn text-2xl font-bold mb-4">创业资金池</h3>
            <p class="text-slate-400 leading-relaxed">
              30%的资金注入创业池，为有潜力的创业项目提供启动资金，助力创新想法转化为成功的商业模式。
            </p>
            <div class="mt-6">
              <span class="text-3xl font-bold text-blue-400">30%</span>
              <span class="text-slate-400 ml-2">创业支持</span>
            </div>
          </div>

          <div class="card-hover bg-slate-800 rounded-2xl p-8 text-center">
            <div class="feature-icon">
              <span>❤️</span>
            </div>
            <h3 class="font-heading-cn text-2xl font-bold mb-4">慈善公益</h3>
            <p class="text-slate-400 leading-relaxed">
              3%的资金用于慈善事业，让商业成功与社会责任并行，共同构建更美好的社会未来。
            </p>
            <div class="mt-6">
              <span class="text-3xl font-bold text-red-400">3%</span>
              <span class="text-slate-400 ml-2">慈善贡献</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-20">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
          <h2 class="font-heading-cn text-4xl font-bold mb-4">
            <span class="gradient-text">投资流程</span>
          </h2>
          <p class="text-xl text-slate-400">
            简单四步，开启您的投资之旅
          </p>
        </div>

        <div class="grid md:grid-cols-4 gap-8">
          <div class="text-center">
            <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">1</div>
            <h3 class="text-xl font-bold mb-2">注册账户</h3>
            <p class="text-slate-400">创建您的个人账户，完成身份验证</p>
          </div>
          <div class="text-center">
            <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">2</div>
            <h3 class="text-xl font-bold mb-2">入金投资</h3>
            <p class="text-slate-400">单笔入金300美元，激活投资账户</p>
          </div>
          <div class="text-center">
            <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">3</div>
            <h3 class="text-xl font-bold mb-2">获得分润</h3>
            <p class="text-slate-400">享受七级分润机制，收益自动分配</p>
          </div>
          <div class="text-center">
            <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">4</div>
            <h3 class="text-xl font-bold mb-2">持续收益</h3>
            <p class="text-slate-400">团队扩张带来持续被动收入</p>
          </div>
        </div>
      </div>
    </section>

    <section class="py-20 bg-slate-800/50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
          <h2 class="font-heading-cn text-4xl font-bold mb-4">
            <span class="gradient-text">资金分配</span>
          </h2>
          <p class="text-xl text-slate-400">
            每一笔投资的透明分配机制
          </p>
        </div>

        <div class="max-w-4xl mx-auto">
          <div class="grid md:grid-cols-2 gap-12 items-center">
            <div>
              <div class="space-y-6">
                <div class="flex items-center justify-between p-4 bg-slate-800 rounded-lg">
                  <span class="text-amber-400 font-medium">七级分润池</span>
                  <span class="text-2xl font-bold text-amber-400">57%</span>
                </div>
                <div class="flex items-center justify-between p-4 bg-slate-800 rounded-lg">
                  <span class="text-blue-400 font-medium">创业资金池</span>
                  <span class="text-2xl font-bold text-blue-400">30%</span>
                </div>
                <div class="flex items-center justify-between p-4 bg-slate-800 rounded-lg">
                  <span class="text-green-400 font-medium">平台预留</span>
                  <span class="text-2xl font-bold text-green-400">10%</span>
                </div>
                <div class="flex items-center justify-between p-4 bg-slate-800 rounded-lg">
                  <span class="text-red-400 font-medium">慈善基金</span>
                  <span class="text-2xl font-bold text-red-400">3%</span>
                </div>
              </div>
            </div>

            <div class="text-center">
              <div class="text-6xl font-bold gradient-text mb-4">300 USD</div>
              <p class="text-slate-400 mb-8">单笔标准投资额</p>
              <button
                class="bg-gradient-to-r from-blue-600 to-amber-500 px-8 py-4 rounded-xl text-lg font-medium hover:shadow-lg transition-all"
                type="button"
                @click="router.push('/invest')"
              >
                了解详情
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-20 bg-gradient-to-r from-blue-600 to-amber-500">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="font-heading-cn text-4xl font-bold text-white mb-4">
          准备好开始您的投资之旅了吗？
        </h2>
        <p class="text-xl text-blue-100 mb-8">
          加入梦之源，与数千名投资者一起，共同创造财富未来
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
          <button
            class="bg-white text-blue-600 px-8 py-4 rounded-xl text-lg font-medium hover:bg-gray-100 transition-colors"
            type="button"
            @click="router.push('/invest')"
          >
            立即投资
          </button>
          <button
            class="border-2 border-white text-white px-8 py-4 rounded-xl text-lg font-medium hover:bg-white hover:text-blue-600 transition-all"
            type="button"
            @click="router.push('/about')"
          >
            了解更多
          </button>
        </div>
      </div>
    </section>

    <SiteFooter show-disclaimer />
  </div>
</template>

<script setup>
import SiteFooter from '../components/SiteFooter.vue'
import SiteNav from '../components/SiteNav.vue'
import { onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import Typed from 'typed.js'

const router = useRouter()

const typedEl = ref(null)
const statsContainer = ref(null)
const stats = ref([
  { label: '累计投资(USD)', target: 50000, value: 0 },
  { label: '活跃投资者', target: 150, value: 0 },
  { label: '成功项目', target: 45, value: 0 },
  { label: '慈善捐赠(USD)', target: 12000, value: 0 }
])

let typedInstance
let observer

const animateNumber = (item, durationMs = 2000) => {
  const start = performance.now()
  const from = 0
  const to = item.target
  const tick = (now) => {
    const progress = Math.min((now - start) / durationMs, 1)
    item.value = Math.floor(from + (to - from) * progress)
    if (progress < 1) {
      requestAnimationFrame(tick)
    }
  }
  requestAnimationFrame(tick)
}

onMounted(() => {
  typedInstance = new Typed(typedEl.value, {
    strings: [
      '连接梦想与资本的创新平台',
      '七级分润机制，公平透明',
      '专业投资，助力创业成功',
      '慈善公益，回馈社会责任'
    ],
    typeSpeed: 50,
    backSpeed: 30,
    backDelay: 2000,
    loop: true
  })

  observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return
      stats.value.forEach((item) => animateNumber(item))
      observer?.disconnect?.()
    })
  }, { threshold: 0.15 })

  if (statsContainer.value) {
    observer.observe(statsContainer.value)
  }
})

onUnmounted(() => {
  typedInstance?.destroy?.()
  typedInstance = undefined
  observer?.disconnect?.()
  observer = undefined
})
</script>
