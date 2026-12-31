<template>
  <div class="grid min-h-screen lg:grid-cols-2">
    <aside class="hidden flex-col justify-between gap-10 bg-brand-50 p-10 lg:flex">
      <!-- Placeholder logo and picture until the client sends the real files. -->
      <p class="flex items-center gap-2 text-lg font-semibold">
        <img src="/favicon.svg" alt="" class="h-9 w-9" />
        MedsPoint
      </p>
      <div
        class="flex min-h-64 flex-1 items-center justify-center rounded-md border border-dashed border-slate-400 text-sm text-slate-600 lg:my-10 lg:max-h-96"
        aria-hidden="true"
      >
        Illustration / product image
      </div>
      <div>
        <p class="text-2xl font-bold tracking-tight">Pharmacy to doorstep, in one place</p>
        <p class="mt-2 text-slate-600">Manage prescriptions, stock and deliveries from a single dashboard.</p>
      </div>
    </aside>
    <main class="flex items-center justify-center bg-white px-6 py-12">
      <div class="w-full max-w-sm">
        <RouterView />
      </div>
    </main>
  </div>
</template>
