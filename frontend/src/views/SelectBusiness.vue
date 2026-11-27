<script setup>
import { ref, onMounted } from 'vue'
import { api } from '../lib/api'

const businesses = ref([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    businesses.value = await api('/tenants', { tenant: '' })
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <main class="mx-auto max-w-xl px-6 py-16">
    <h1 class="text-3xl font-semibold tracking-tight">Choose your business</h1>
    <p class="mt-2 text-muted">Pick the place you manage or want to book.</p>

    <UAlert v-if="error" class="mt-6" color="error" variant="subtle" :title="error" />

    <ul class="mt-8 divide-y divide-default rounded-lg border border-default">
      <li v-if="loading" class="p-4 text-muted">Loading businesses…</li>
      <li v-else-if="!businesses.length && !error" class="p-4 text-muted">
        No businesses yet. Create one with <code>php artisan tenant:create "Name"</code>.
      </li>
      <li v-for="b in businesses" :key="b.id" class="flex items-center gap-4 p-4">
        <img v-if="b.icon" :src="b.icon" :alt="`${b.business_name} icon`" class="size-10 rounded-md object-cover" />
        <span v-else class="grid size-10 place-items-center rounded-md bg-primary/10 font-semibold text-primary">
          {{ b.business_name[0] }}
        </span>
        <span class="flex-1 font-medium">{{ b.business_name }}</span>
        <UButton :to="`/${b.slug}/reserve`" color="neutral" variant="ghost">Book a stay</UButton>
        <UButton :to="`/${b.slug}/login`">Admin login</UButton>
      </li>
    </ul>
  </main>
</template>
