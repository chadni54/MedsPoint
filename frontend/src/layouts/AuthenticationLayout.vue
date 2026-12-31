<template>
  <div class="flex min-h-screen items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
      <RouterLink :to="{ name: 'home' }" class="mb-6 flex items-center justify-center gap-2 text-lg font-semibold">
        <img src="/favicon.svg" alt="" class="h-9 w-9" />
        MedsPoint
      </RouterLink>
      <div class="rounded-2xl border border-slate-200 bg-white p-7">
        <RouterView />
      </div>
    </div>
  </div>
</template>
