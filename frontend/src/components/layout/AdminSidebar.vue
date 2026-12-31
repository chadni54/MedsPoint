<template>
  <nav aria-label="Main" class="bg-slate-100 px-3 py-4 lg:min-h-screen lg:w-60 lg:shrink-0">
    <RouterLink :to="{ name: 'dashboard' }" class="flex items-center gap-2 px-3 text-lg font-semibold">
      <img src="/favicon.svg" alt="" class="h-8 w-8" />
      MedsPoint
    </RouterLink>
    <div class="mt-4 flex flex-wrap gap-x-4 lg:block">
      <section v-for="group in groups" :key="group.title" class="lg:mb-5">
        <h2 class="px-3 py-1 text-xs font-medium tracking-wide text-slate-600 uppercase">{{ group.title }}</h2>
        <ul>
          <li v-for="item in group.items" :key="item.route">
            <RouterLink
              :to="{ name: item.route }"
              class="flex items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-600"
              :class="isCurrent(item) ? 'bg-brand-600 text-white' : 'hover:bg-slate-200'"
              :aria-current="isCurrent(item) ? 'page' : undefined"
            >
              <component :is="item.icon" class="h-4.5 w-4.5" aria-hidden="true" />
              {{ item.label }}
            </RouterLink>
          </li>
        </ul>
      </section>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { navigation } from '@/components/layout/navigation';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const route = useRoute();
const authStore = useAuthStore();

const groups = computed(() =>
  navigation
    .map((group) => ({ ...group, items: group.items.filter((item) => !item.permission || authStore.can(item.permission)) }))
    .filter((group) => group.items.length > 0),
);

/** A page below a menu item, such as Edit patient, names it in meta.section. */
const isCurrent = (item) => (route.meta.section ?? route.name) === item.route;
</script>
