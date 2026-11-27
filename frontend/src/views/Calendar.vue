<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { api } from '../lib/api'

const pad = (n) => String(n).padStart(2, '0')
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const t12 = (s) => {
  const h = Number(s.slice(11, 13))
  return `${h % 12 || 12}:${s.slice(14, 16)} ${h < 12 ? 'AM' : 'PM'}`
}

const now = new Date()
const cursor = ref(new Date(now.getFullYear(), now.getMonth(), 1))
const bookings = ref([])
const selected = ref(null)
const error = ref('')
const todayIso = iso(now)

const monthKey = computed(() => `${cursor.value.getFullYear()}-${pad(cursor.value.getMonth() + 1)}`)
const title = computed(() => cursor.value.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' }))

async function load() {
  error.value = ''
  try {
    bookings.value = await api('/calendar', { query: { month: monthKey.value } })
  } catch (e) {
    error.value = e.message
  }
}
onMounted(load)
watch(monthKey, load)

function shift(n) {
  cursor.value = new Date(cursor.value.getFullYear(), cursor.value.getMonth() + n, 1)
  selected.value = null
}
function today() {
  cursor.value = new Date(now.getFullYear(), now.getMonth(), 1)
  selected.value = todayIso
}

// Two stays conflict if their date-times overlap (a 12 PM check-out and 2 PM check-in is fine).
const overlaps = (list) => list.some((a, i) => list.slice(i + 1).some((b) => a.check_in < b.check_out && b.check_in < a.check_out))

const cells = computed(() => {
  const first = cursor.value
  const total = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate()
  const out = Array.from({ length: first.getDay() }, () => null)
  for (let d = 1; d <= total; d++) {
    const date = iso(new Date(first.getFullYear(), first.getMonth(), d))
    const items = bookings.value.filter((b) => b.check_in.slice(0, 10) <= date && b.check_out.slice(0, 10) >= date)
    const booked = items.some((b) => b.check_out.slice(0, 10) !== date || b.check_in.slice(0, 10) === date)
    out.push({ day: d, date, items, booked, conflict: overlaps(items) })
  }
  return out
})

const selectedCell = computed(() => cells.value.find((c) => c && c.date === selected.value))

const checksOutOn = (b, date) => b.check_out.slice(0, 10) === date
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-semibold tracking-tight">Calendar</h1>
      <div class="flex items-center gap-2">
        <UButton color="neutral" variant="outline" icon="lucide:chevron-left" aria-label="Previous month" @click="shift(-1)" />
        <span class="w-40 text-center font-medium">{{ title }}</span>
        <UButton color="neutral" variant="outline" icon="lucide:chevron-right" aria-label="Next month" @click="shift(1)" />
        <UButton color="neutral" variant="outline" @click="today">Today</UButton>
      </div>
    </div>

    <UAlert v-if="error" color="error" variant="subtle" :title="error" />

    <div class="overflow-x-auto">
      <div class="min-w-[640px]">
        <div class="grid grid-cols-7 gap-1 pb-1 text-center text-xs text-muted">
          <div v-for="d in ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']" :key="d">{{ d }}</div>
        </div>
        <div class="grid grid-cols-7 gap-1">
          <template v-for="(c, i) in cells" :key="i">
            <div v-if="!c" />
            <button
              v-else
              type="button"
              class="min-h-24 rounded-md border p-1.5 text-left align-top transition-colors"
              :class="[
                c.conflict ? 'border-error/60 bg-error/15' : c.booked ? 'border-primary/40 bg-primary/15' : 'border-default hover:bg-elevated',                c.date === todayIso ? 'ring-2 ring-primary' : '',
                c.date === selected ? 'outline outline-2 outline-offset-1 outline-inverted' : '',
              ]"
              @click="selected = c.date"
            >
              <div class="text-sm font-medium">{{ c.day }}</div>
              <div v-for="b in c.items.slice(0, 2)" :key="b.id" class="mt-1 text-xs">
                <div class="truncate">{{ b.last_name }}</div>
                <div v-if="checksOutOn(b, c.date)" class="text-muted">Will check out today at {{ t12(b.check_out) }}</div>              </div>
              <div v-if="c.items.length > 2" class="text-xs text-muted">+{{ c.items.length - 2 }} more</div>
            </button>
          </template>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap gap-4 text-sm text-muted">
      <span class="flex items-center gap-2"><i class="size-3 rounded-sm border border-primary/40 bg-primary/15" /> Booked</span>
      <span class="flex items-center gap-2"><i class="size-3 rounded-sm border border-error/60 bg-error/15" /> Overlapping stays</span>
      <span class="flex items-center gap-2"><i class="size-3 rounded-sm border border-default" /> Available</span>
    </div>

    <section v-if="selectedCell">
      <h2 class="mb-2 text-lg font-medium">{{ new Date(selectedCell.date + 'T00:00').toLocaleDateString('en-PH', { dateStyle: 'full' }) }}</h2>
      <p v-if="!selectedCell.items.length" class="text-sm text-muted">Available. No approved reservations touch this date.</p>
      <ul v-else class="divide-y divide-default rounded-lg border border-default">
        <li v-for="b in selectedCell.items" :key="b.id" class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
          <span class="font-medium">{{ b.first_name }} {{ b.last_name }} <span class="font-normal text-muted">· {{ b.number_of_pax }} guest{{ b.number_of_pax > 1 ? 's' : '' }}</span></span>
          <span class="text-muted">{{ b.check_in.slice(0, 10) }} {{ t12(b.check_in) }} → {{ b.check_out.slice(0, 10) }} {{ t12(b.check_out) }}</span>
        </li>
      </ul>
    </section>
  </div>
</template>