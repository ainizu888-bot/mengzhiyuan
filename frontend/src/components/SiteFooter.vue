<template>
  <footer class="bg-slate-900 py-12 border-t border-slate-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center">
        <div class="flex items-center justify-center space-x-3 mb-4">
          <img src="/mzy/resources/logo.png" alt="梦之源" class="h-8 w-8" />
          <span class="font-heading-cn text-xl font-bold gradient-text">梦之源</span>
        </div>
        <p class="text-slate-400 text-sm">
          © 2025 梦之源创业投资平台. 连接梦想与资本，共创美好未来.
        </p>
        <p v-if="showDisclaimer" class="text-slate-500 text-xs mt-2">
          本平台为演示级源码，禁止直接用于生产环境。涉及资金业务需取得相应金融牌照。
        </p>
      </div>
    </div>
  </footer>
</template>

<script setup>
defineProps({
  showDisclaimer: {
    type: Boolean,
    default: false
  }
})
</script>

