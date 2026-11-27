<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../lib/api'

const slug = useRoute().params.slug
const pad = (n) => String(n).padStart(2, '0')
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`

const now = new Date()
const todayIso = iso(now)
const cursor = ref(new Date(now.getFullYear(), now.getMonth(), 1))
const business = ref(null)
const booked = ref(new Set())
const error = ref('')

const monthKey = computed(() => `${cursor.value.getFullYear()}-${pad(cursor.value.getMonth() + 1)}`)
const title = computed(() => cursor.value.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' }))

async function load() {
  error.value = ''
  try {
    const res = await api('/availability', { query: { month: monthKey.value } })
    booked.value = new Set(res.booked)
  } catch (e) {
    error.value = e.message
  }
}

onMounted(async () => {
  business.value = await api(`/tenants/${slug}`, { tenant: '' }).catch(() => null)
  load()
})
watch(monthKey, load)

const shift = (n) => (cursor.value = new Date(cursor.value.getFullYear(), cursor.value.getMonth() + n, 1))
const goToday = () => (cursor.value = new Date(now.getFullYear(), now.getMonth(), 1))

const cells = computed(() => {
  const first = cursor.value
  const total = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate()
  const out = Array.from({ length: first.getDay() }, () => null)
  for (let d = 1; d <= total; d++) {
    const date = iso(new Date(first.getFullYear(), first.getMonth(), d))
    out.push({ day: d, date, booked: booked.value.has(date), past: date < todayIso })
  }
  return out
})
</script>

<template>
  <main class="mx-auto max-w-3xl px-4 py-10">
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <img v-if="business?.logo" :src="business.logo" :alt="business.business_name" class="h-10" />
        <div>
          <h1 class="text-2xl font-semibold tracking-tight">Availability</h1>
          <p class="text-muted">{{ business?.business_name }}</p>
        </div>
      </div>
      <UButton :to="`/${slug}/reserve`">Reserve your stay</UButton>
    </header>

    <div class="mb-4 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <UButton color="neutral" variant="outline" icon="lucide:chevron-left" aria-label="Previous month" @click="shift(-1)" />
        <span class="w-40 text-center font-medium">{{ title }}</span>
        <UButton color="neutral" variant="outline" icon="lucide:chevron-right" aria-label="Next month" @click="shift(1)" />
      </div>
      <UButton color="neutral" variant="outline" @click="goToday">Today</UButton>
    </div>

    <UAlert v-if="error" class="mb-4" color="error" variant="subtle" :title="error" />

    <div class="grid grid-cols-7 gap-1 pb-1 text-center text-xs text-muted">
      <div v-for="d in ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']" :key="d">{{ d }}</div>
    </div>
    <div class="grid grid-cols-7 gap-1">
      <template v-for="(c, i) in cells" :key="i">
        <div v-if="!c" />
        <div
          v-else
          class="min-h-16 rounded-md border p-1.5 text-sm"
          :class="[
            c.booked ? 'border-primary/40 bg-primary/15' : 'border-default',
            c.date === todayIso ? 'ring-2 ring-primary' : '',
            c.past ? 'opacity-40' : '',
          ]"
        >
          <div class="font-medium">{{ c.day }}</div>
          <div v-if="c.booked" class="text-xs text-muted">Booked</div>
        </div>
      </template>
    </div>

    <div class="mt-4 flex flex-wrap gap-4 text-sm text-muted">
      <span class="flex items-center gap-2"><i class="size-3 rounded-sm border border-primary/40 bg-primary/15" /> Booked</span>
      <span class="flex items-center gap-2"><i class="size-3 rounded-sm border border-default" /> Available</span>
    </div>
    <p class="mt-3 text-sm text-muted">Reservations are confirmed once your payment is verified.</p>
  </main>
</template>