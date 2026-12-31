<template>
  <div class="flex min-h-screen flex-col">
    <SiteHeader />
    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-10">
      <RouterView />
    </main>
    <footer class="border-t border-slate-200 py-6 text-center text-sm text-slate-500">
      © {{ new Date().getFullYear() }} MedsPoint
    </footer>
  </div>
</template>

<script setup>
import SiteHeader from '@/components/layout/SiteHeader.vue';
</script>
