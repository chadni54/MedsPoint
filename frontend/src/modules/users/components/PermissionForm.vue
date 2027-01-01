<template>
  <form novalidate @submit.prevent="submit">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold">{{ role.name }}</h1>
        <p class="mt-1 text-sm text-slate-600">Choose the modules and actions. The change applies to every user with this role.</p>
      </div>
      <div class="flex gap-3">
        <RouterLink :to="{ name: 'roles' }" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save permissions' }}</button>
      </div>
    </header>

    <ErrorBox v-if="message || Object.keys(errors).length" class="mt-5">
      {{ message || Object.values(errors)[0][0] }}
      <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
    </ErrorBox>

    <div class="card mt-5 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th scope="col">Module</th><th v-for="(label, action) in ACTIONS" :key="action" scope="col">{{ label }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="module in role.modules" :key="module.code">
            <th scope="row" class="text-left font-medium">{{ module.name }}</th>
            <td v-for="(label, action) in ACTIONS" :key="action">
              <input
                v-if="module.actions.includes(action)"
                type="checkbox"
                class="h-4.5 w-4.5 cursor-pointer accent-brand-600"
                :aria-label="`${module.name}: ${label}`"
                :checked="form[module.code].includes(action)"
                @change="toggle(module, action, $event.target.checked)"
              />
              <template v-else><span aria-hidden="true">—</span><span class="sr-only">Does not exist</span></template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="mt-3 text-sm text-slate-600">Add and Edit are one permission in most modules, so they change together. Every other action needs View.</p>

    <section v-if="role.other_rights.length" class="card mt-5 p-5 text-sm">
      <h2 class="font-semibold">Other rights of this role</h2>
      <p class="mt-1 text-slate-600">They have no box above. They stay as they are, also when you take View away.</p>
      <ul class="mt-3 list-disc space-y-1 pl-5">
        <li v-for="right in role.other_rights" :key="right">{{ right }}</li>
      </ul>
    </section>
  </form>
</template>

<script setup>
import { reactive } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { ACTIONS, countUsers } from '@/modules/users/labels';
import { roleService } from '@/modules/users/services/userService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ role: { type: Object, required: true } });
const emit = defineEmits(['saved']);

const flash = useFlashStore();
const authStore = useAuthStore();
const allActions = Object.keys(ACTIONS);

// Module => ticked actions, always in the same order, so that ticking a box twice is no change.
const form = reactive(Object.fromEntries(props.role.modules.map((module) => [module.code, inOrder(module.allowed)])));
const { allowLeaving } = useUnsavedChanges(form);

function inOrder(actions) {
  return allActions.filter((action) => actions.includes(action));
}

/** The server refuses what these rules prevent. */
function toggle(module, action, isTicked) {
  const together = module.linked.find((group) => group.includes(action)) ?? [action];
  const ticked = form[module.code];

  if (isTicked) form[module.code] = inOrder([...ticked, ...together, 'view']);
  else if (together.includes('view')) form[module.code] = [];
  else form[module.code] = ticked.filter((one) => !together.includes(one));
}

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  flash.clear();
  const { data } = await roleService.save(props.role.code, { version: props.role.version, modules: form });
  const { role } = data.data;

  allowLeaving();
  flash.show(data.message, `The change applies to ${countUsers(role.users)}.`);
  // The own menu.
  if (role.code === authStore.user.user_type.code) await authStore.refresh();
  emit('saved', role);
});

function reloadPage() {
  allowLeaving();
  window.location.reload();
}
</script>
