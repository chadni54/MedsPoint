<template>
  <section class="rounded-lg bg-blue-700 p-6 text-white">
    <CheckCircleIcon class="h-14 w-14" aria-hidden="true" />
    <h1 class="mt-3 text-3xl font-bold tracking-tight">Password updated</h1>
    <p class="mt-2">Your password has been changed. Log in with your new password.</p>
    <RouterLink
      :to="{ name: 'login' }"
      class="mt-5 flex h-12 items-center justify-center rounded-md bg-white font-semibold text-slate-900 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
    >
      Back to log in
    </RouterLink>
  </section>
</template>

<script setup>
import { CheckCircleIcon } from '@heroicons/vue/24/outline';
</script>
