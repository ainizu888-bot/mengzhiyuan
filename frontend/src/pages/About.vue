<template>
  <div>
    <SiteNav />

    <section class="pt-24 pb-16 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading-cn text-4xl md:text-6xl font-bold mb-6">
          <span class="gradient-text">关于梦之源</span>
        </h1>
        <p class="text-xl text-slate-300 max-w-3xl mx-auto">
          连接梦想与资本的创新平台，致力于为创业者和投资者创造双赢价值
        </p>
      </div>
    </section>

    <section class="py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
          <div>
            <h2 class="font-heading-cn text-3xl font-bold mb-6">
              <span class="gradient-text">我们的故事</span>
            </h2>
            <div class="space-y-6 text-slate-300 leading-relaxed">
              <p>
                梦之源创业投资平台成立于2024年，源于一个简单的信念：每一个创新的想法都值得被看见，
                每一个创业的梦想都值得被支持。我们相信，通过连接有梦想的人和有远见的投资者，
                可以创造出改变世界的力量。
              </p>
              <p>
                平台采用创新的七级分润机制，确保每一位参与者都能公平地分享收益。
                我们不仅关注商业成功，更注重社会责任，将3%的资金用于慈善事业，
                让商业的力量惠及更多需要帮助的人。
              </p>
              <p>
                从最初的几位创始人到如今服务数千名用户，梦之源始终坚持透明、公平、创新的价值观，
                致力于成为最受信赖的创业投资平台。
              </p>
            </div>
          </div>

          <div class="relative">
            <img src="/mzy/resources/startup-team.png" alt="Our Team" class="rounded-2xl shadow-2xl" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 to-transparent rounded-2xl"></div>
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
