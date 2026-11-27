<script setup>
import { ref, watch, onMounted, h, resolveComponent } from 'vue'
import { api, peso } from '../lib/api'

const UCheckbox = resolveComponent('UCheckbox')
const USelect = resolveComponent('USelect')

const rows = ref([])
const meta = ref({ current_page: 1, last_page: 1 })
const filters = ref({ q: '', status: '', month: '' })
const error = ref('')

const statusOptions = ['pending', 'on-going', 'completed', 'cancelled', 'no_show']

const UButton = resolveComponent('UButton')   // you register it globally, so this resolves

const statusFilter = [{ label: 'All statuses', value: 'all' }, ...statusOptions.map((s) => ({ label: s, value: s }))]
async function approve(row) {
  if (!confirm(`Payment received from ${row.first_name} ${row.last_name}? This approves the reservation.`)) return
  try {
    Object.assign(row, await api(`/reservations/${row.id}/approve`, { method: 'POST' }))
  } catch (e) {
    error.value = e.message
  }
}

async function load(page = 1) {
  try {
    const res = await api('/reservations', { query: { ...filters.value, page } })
    rows.value = res.data
    meta.value = res
  } catch (e) {
    error.value = e.message
  }
}

async function patch(row, field, value) {
  try {
    const updated = await api(`/reservations/${row.id}`, { method: 'PATCH', body: { [field]: value } })
    Object.assign(row, updated)
  } catch (e) {
    error.value = e.message
    await load(meta.value.current_page)
  }
}

const flag = (field) => ({ row }) =>
  h(UCheckbox, { modelValue: row.original[field], 'onUpdate:modelValue': (v) => patch(row.original, field, v), 'aria-label': field })

const fmt = (d) => new Date(d).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' })

const columns = [
  { header: 'Guest', cell: ({ row }) => h('div', [h('div', { class: 'font-medium' }, `${row.original.first_name} ${row.original.last_name}`), h('div', { class: 'text-xs text-muted' }, row.original.contact_number)]) },
  { header: 'Stay', cell: ({ row }) => h('div', { class: 'text-xs' }, [h('div', fmt(row.original.datetime_of_check_in)), h('div', { class: 'text-muted' }, `to ${fmt(row.original.datetime_of_check_out)}`)]) },
  { header: 'Rate', cell: ({ row }) => row.original.rate?.name },
  { header: 'Paid', cell: ({ row }) => peso(row.original.total_amount_paid) },
  { header: 'SD paid', cell: flag('is_sd_paid') },
  { header: 'GAF', cell: flag('is_gaf_complete') },
  { header: 'Passcode', cell: flag('is_passcode_complete') },
  {
    header: 'Status',
    cell: ({ row }) =>
      row.original.status === 'pending'
        ? h('div', { class: 'flex gap-2' }, [
            h(UButton, { size: 'sm', onClick: () => approve(row.original) }, () => 'Approve'),
            h(UButton, { size: 'sm', color: 'neutral', variant: 'outline', onClick: () => patch(row.original, 'status', 'cancelled') }, () => 'Decline'),
          ])
        : h(USelect, { modelValue: row.original.status, items: statusOptions, size: 'sm', 'onUpdate:modelValue': (v) => patch(row.original, 'status', v) }),
  },
]

onMounted(() => load())
let t
watch(filters, () => { clearTimeout(t); t = setTimeout(() => load(), 300) }, { deep: true })
</script>

<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-semibold tracking-tight">Reservations</h1>

    <div class="flex flex-wrap gap-3">
      <UInput v-model="filters.q" placeholder="Search name or email" class="w-64" />
      <UInput v-model="filters.month" type="month" />
      <USelect :model-value="filters.status || 'all'" :items="statusFilter" class="w-44"
        @update:model-value="(v) => (filters.status = v === 'all' ? '' : v)" />
    </div>

    <UAlert v-if="error" color="error" variant="subtle" :title="error" close @update:open="error = ''" />

    <UTable :data="rows" :columns="columns" class="rounded-lg border border-default" />
    <p v-if="!rows.length" class="text-sm text-muted">No reservations match these filters.</p>

    <div class="flex items-center gap-3">
      <UButton color="neutral" variant="outline" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">Previous</UButton>
      <span class="text-sm text-muted">Page {{ meta.current_page }} of {{ meta.last_page }}</span>
      <UButton color="neutral" variant="outline" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next</UButton>
    </div>
  </div>
</template>
