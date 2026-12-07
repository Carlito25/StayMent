<script setup>
import { ref, reactive, computed, watch, onMounted, h, resolveComponent } from 'vue'
import { api, peso } from '../lib/api'

const UCheckbox = resolveComponent('UCheckbox')
const USelect = resolveComponent('USelect')
const UButton = resolveComponent('UButton')

const rows = ref([])
const meta = ref({ current_page: 1, last_page: 1 })
const filters = ref({ q: '', status: '', month: '' })
const error = ref('')
const rates = ref([])

const statusOptions = ['pending', 'on-going', 'completed', 'cancelled', 'no_show']
const statusFilter = [{ label: 'All statuses', value: 'all' }, ...statusOptions.map((s) => ({ label: s, value: s }))]
const paxOptions = [1, 2, 3, 4].map((n) => ({ label: `${n} guest${n > 1 ? 's' : ''}`, value: n }))
const paymentOptions = [
  { label: 'Downpayment', value: 'downpayment' },
  { label: 'Downpayment + security deposit', value: 'downpayment + security_deposit' },
]
const rateOptions = computed(() => rates.value.map((r) => ({ label: `${r.name} — ${peso(r.rates)}`, value: r.id })))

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

// Stored times are plain wall-clock times that the API sends with a "Z", so read them as UTC
const fmt = (d) => new Date(d).toLocaleString('en-PH', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: 'UTC',
})
// "2026-12-07T19:00:00.000000Z" -> "2026-12-07T19:00" for <input type="datetime-local">
const dtLocal = (d) => (d ? String(d).slice(0, 16) : '')

/* ---------------- Complete reservation (settle total amount paid) ---------------- */
const completeOpen = ref(false)
const completeRow = ref(null)
const completeAmount = ref(0)
const completeSaving = ref(false)
const completeError = ref('')

function askComplete(row) {
  completeRow.value = row
  // Default to the full rate price; fall back to what was already paid
  completeAmount.value = Number(row.rate?.rates) || Number(row.total_amount_paid) || 0
  completeError.value = ''
  completeOpen.value = true
}

async function confirmComplete() {
  completeSaving.value = true
  completeError.value = ''
  try {
    const updated = await api(`/reservations/${completeRow.value.id}`, {
      method: 'PATCH',
      body: { status: 'completed', total_amount_paid: completeAmount.value },
    })
    Object.assign(completeRow.value, updated)
    completeOpen.value = false
  } catch (e) {
    completeError.value = e.message
  } finally {
    completeSaving.value = false
  }
}

function changeStatus(row, v) {
  if (v === 'completed' && row.status !== 'completed') askComplete(row)
  else patch(row, 'status', v)
}

const paymentLabel = (v) =>
  ({ downpayment: 'Downpayment', 'downpayment + security_deposit': 'Downpayment + SD' })[v] ?? v
const fbUrl = (u) => (/^https?:\/\//i.test(u) ? u : `https://${u}`)

/* ---------------- Edit reservation ---------------- */
const editOpen = ref(false)
const editId = ref(null)
const editSaving = ref(false)
const editError = ref('')
const editErrors = ref({})
const editForm = reactive({
  first_name: '', last_name: '', email: '', contact_number: '', facebook_link: '',
  rate_id: null, datetime_of_check_in: '', datetime_of_check_out: '',
  number_of_pax: 2, pool_access_count: null,
  payment_type_made: 'downpayment', total_amount_paid: 0,
})
const eerr = (key) => editErrors.value[key]?.[0]

function openEdit(r) {
  editId.value = r.id
  editError.value = ''
  editErrors.value = {}
  Object.assign(editForm, {
    first_name: r.first_name, last_name: r.last_name, email: r.email,
    contact_number: r.contact_number, facebook_link: r.facebook_link ?? '',
    rate_id: r.rate_id, datetime_of_check_in: dtLocal(r.datetime_of_check_in),
    datetime_of_check_out: dtLocal(r.datetime_of_check_out),
    number_of_pax: r.number_of_pax, pool_access_count: r.pool_access_count ?? null,
    payment_type_made: r.payment_type_made, total_amount_paid: Number(r.total_amount_paid ?? 0),
  })
  editOpen.value = true
}

async function saveEdit() {
  editSaving.value = true
  editError.value = ''
  editErrors.value = {}
  try {
    const updated = await api(`/reservations/${editId.value}`, {
      method: 'PATCH',
      body: {
        ...editForm,
        facebook_link: editForm.facebook_link || null,
        pool_access_count: editForm.pool_access_count || null,
      },
    })
    const row = rows.value.find((x) => x.id === editId.value)
    if (row) Object.assign(row, updated)
    editOpen.value = false
  } catch (e) {
    editError.value = e.message
    editErrors.value = e.errors || {}
  } finally {
    editSaving.value = false
  }
}

/* ---------------- Parking modal (view, copy, edit) ---------------- */
const parkingRow = ref(null)        // reservation whose parking is shown in the modal
const parkingOpen = ref(false)
const parkingEditing = ref(false)
const parkingDraft = ref([])
const parkingSaving = ref(false)
const parkingError = ref('')
const parkingErrors = ref({})
const copiedKey = ref('')           // 'all' or the vehicle id that was just copied

const blankVehicle = () => ({ id: null, driver_name: '', cp_number: '', vehicle_model: '', plate_number: '', color: '' })
const perr = (i, field) => parkingErrors.value[`parking.${i}.${field}`]?.[0]

function startParkingEdit() {
  parkingDraft.value = (parkingRow.value?.parking ?? []).map((p) => ({
    id: p.id, driver_name: p.driver_name, cp_number: p.cp_number,
    vehicle_model: p.vehicle_model, plate_number: p.plate_number, color: p.color,
  }))
  if (!parkingDraft.value.length) parkingDraft.value.push(blankVehicle())
  parkingError.value = ''
  parkingErrors.value = {}
  parkingEditing.value = true
}

function openParking(r, edit = false) {
  parkingRow.value = r
  copiedKey.value = ''
  parkingEditing.value = false
  parkingOpen.value = true
  if (edit) startParkingEdit()
}

async function saveParking() {
  parkingSaving.value = true
  parkingError.value = ''
  parkingErrors.value = {}
  try {
    const updated = await api(`/reservations/${parkingRow.value.id}`, {
      method: 'PATCH',
      body: { parking: parkingDraft.value },
    })
    Object.assign(parkingRow.value, updated)
    parkingEditing.value = false
  } catch (e) {
    parkingError.value = e.message
    parkingErrors.value = e.errors || {}
  } finally {
    parkingSaving.value = false
  }
}

const vehicleText = (p, i) =>
  [
    `Vehicle ${i + 1}`,
    `Driver: ${p.driver_name}`,
    `Contact number: ${p.cp_number}`,
    `Vehicle model: ${p.vehicle_model}`,
    `Plate number: ${p.plate_number}`,
    `Color: ${p.color}`,
  ].join('\n')

const allParkingText = (r) =>
  [`Guest: ${r.first_name} ${r.last_name}`, ...(r.parking ?? []).map(vehicleText)].join('\n\n')

async function copy(text, key) {
  try {
    await navigator.clipboard.writeText(text)
  } catch {
    // Fallback for non-HTTPS pages where the Clipboard API is blocked
    const ta = document.createElement('textarea')
    ta.value = text
    document.body.appendChild(ta)
    ta.select()
    document.execCommand('copy')
    ta.remove()
  }
  copiedKey.value = key
  setTimeout(() => { if (copiedKey.value === key) copiedKey.value = '' }, 1500)
}

const columns = [
  {
    header: 'Guest',
    cell: ({ row }) => {
      const r = row.original
      const count = r.parking?.length || r.parking_count || 0
      const plates = (r.parking ?? []).map((p) => p.plate_number).filter(Boolean).join(', ')
      return h('div', [
        h('div', { class: 'font-medium' }, `${r.first_name} ${r.last_name}`),
        h('div', { class: 'text-xs text-muted' }, r.contact_number),
        count
          ? h(UButton, {
              size: 'xs', color: 'info', variant: 'subtle', icon: 'lucide:car',
              class: 'mt-1',
              title: plates || undefined,
              onClick: () => openParking(r),
            }, () => (count > 1 ? `Parking ×${count}` : 'Parking'))
          : h(UButton, {
              size: 'xs', color: 'neutral', variant: 'ghost', icon: 'lucide:plus',
              class: 'mt-1',
              onClick: () => openParking(r, true),
            }, () => 'Add parking'),
      ])
    },
  },
  { header: 'Email', cell: ({ row }) => h('div', { class: 'text-xs' }, row.original.email) },
  { header: 'Stay', cell: ({ row }) => h('div', { class: 'text-xs' }, [h('div', fmt(row.original.datetime_of_check_in)), h('div', { class: 'text-muted' }, `to ${fmt(row.original.datetime_of_check_out)}`)]) },
  { header: 'Rate', cell: ({ row }) => row.original.rate?.name },
  { header: 'Guests', cell: ({ row }) => row.original.number_of_pax },
  { header: 'Pool access', cell: ({ row }) => row.original.pool_access_count ?? '—' },
  {
    header: 'Payment',
    cell: ({ row }) =>
      row.original.status === 'completed'
        ? h('div', { class: 'text-xs font-medium text-success', title: `Paid as: ${paymentLabel(row.original.payment_type_made)}` }, 'Completed')
        : h('div', { class: 'text-xs' }, paymentLabel(row.original.payment_type_made)),
  },
  { header: 'Total paid', cell: ({ row }) => peso(row.original.total_amount_paid) },
  {
    header: 'Facebook',
    cell: ({ row }) =>
      row.original.facebook_link
        ? h('a', { href: fbUrl(row.original.facebook_link), target: '_blank', rel: 'noopener noreferrer', class: 'text-xs text-primary underline' }, 'Profile')
        : h('span', { class: 'text-muted' }, '—'),
  },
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
        : h(USelect, { modelValue: row.original.status, items: statusOptions, size: 'sm', 'onUpdate:modelValue': (v) => changeStatus(row.original, v) }),
  },
  {
    id: 'actions',
    header: '',
    cell: ({ row }) =>
      h(UButton, {
        size: 'xs', color: 'neutral', variant: 'ghost', icon: 'lucide:pencil',
        'aria-label': 'Edit reservation', title: 'Edit reservation',
        onClick: () => openEdit(row.original),
      }),
  },
]

onMounted(async () => {
  load()
  rates.value = await api('/rates').catch(() => [])
})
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

    <!-- Complete reservation -->
    <UModal
      v-model:open="completeOpen"
      title="Mark as completed"
      :description="completeRow ? `${completeRow.first_name} ${completeRow.last_name}: confirm the total amount paid.` : ''"
      :ui="{ overlay: 'z-50', content: 'z-50' }"
    >
      <template #body>
        <div class="space-y-3">
          <p v-if="completeRow" class="text-sm text-muted">
            Paid so far: {{ peso(completeRow.total_amount_paid) }}
            <template v-if="completeRow.rate?.rates"> · Rate: {{ peso(completeRow.rate.rates) }}</template>
          </p>
          <UFormField label="Total amount paid (PHP)">
            <UInput v-model.number="completeAmount" type="number" min="0" step="0.01" class="w-full" />
          </UFormField>
          <UAlert v-if="completeError" color="error" variant="subtle" :title="completeError" />
        </div>
      </template>
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="outline" @click="completeOpen = false">Cancel</UButton>
          <UButton :loading="completeSaving" @click="confirmComplete">Complete reservation</UButton>
        </div>
      </template>
    </UModal>

    <!-- Edit reservation -->
    <UModal
      v-model:open="editOpen"
      title="Edit reservation"
      description="Update the guest and stay details."
      :ui="{ overlay: 'z-50', content: 'z-50' }"
    >
      <template #body>
        <div class="space-y-4">
          <div class="grid gap-4 sm:grid-cols-2">
            <UFormField label="First name" :error="eerr('first_name')"><UInput v-model="editForm.first_name" class="w-full" /></UFormField>
            <UFormField label="Last name" :error="eerr('last_name')"><UInput v-model="editForm.last_name" class="w-full" /></UFormField>
            <UFormField label="Email" :error="eerr('email')"><UInput v-model="editForm.email" type="email" class="w-full" /></UFormField>
            <UFormField label="Contact number" :error="eerr('contact_number')"><UInput v-model="editForm.contact_number" class="w-full" /></UFormField>
          </div>
          <UFormField label="Facebook profile link" :error="eerr('facebook_link')"><UInput v-model="editForm.facebook_link" class="w-full" /></UFormField>

          <UFormField label="Rate" :error="eerr('rate_id')">
            <USelect v-model="editForm.rate_id" :items="rateOptions" placeholder="Choose a rate" class="w-full" />
          </UFormField>

          <div class="grid gap-4 sm:grid-cols-2">
            <UFormField label="Check-in" :error="eerr('datetime_of_check_in')"><UInput v-model="editForm.datetime_of_check_in" type="datetime-local" class="w-full" /></UFormField>
            <UFormField label="Check-out" :error="eerr('datetime_of_check_out')"><UInput v-model="editForm.datetime_of_check_out" type="datetime-local" class="w-full" /></UFormField>
            <UFormField label="Number of guests" :error="eerr('number_of_pax')"><USelect v-model="editForm.number_of_pax" :items="paxOptions" class="w-full" /></UFormField>
            <UFormField label="Pool access (people)" :error="eerr('pool_access_count')"><UInput v-model.number="editForm.pool_access_count" type="number" min="0" class="w-full" /></UFormField>
            <UFormField label="Payment type" :error="eerr('payment_type_made')"><USelect v-model="editForm.payment_type_made" :items="paymentOptions" class="w-full" /></UFormField>
            <UFormField label="Total amount paid (PHP)" :error="eerr('total_amount_paid')"><UInput v-model.number="editForm.total_amount_paid" type="number" min="0" step="0.01" class="w-full" /></UFormField>
          </div>

          <UAlert v-if="editError" color="error" variant="subtle" :title="editError" />
        </div>
      </template>

      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="outline" @click="editOpen = false">Cancel</UButton>
          <UButton :loading="editSaving" @click="saveEdit">Save changes</UButton>
        </div>
      </template>
    </UModal>

    <!-- Parking: view, copy, edit -->
    <UModal
      v-model:open="parkingOpen"
      :title="parkingRow ? `Parking: ${parkingRow.first_name} ${parkingRow.last_name}` : 'Parking'"
      :description="parkingEditing ? 'Edit, add or remove vehicles.' : 'Vehicles registered for this reservation.'"
      :ui="{ overlay: 'z-50', content: 'z-50' }"
    >
      <template #body>
        <!-- Edit mode -->
        <div v-if="parkingEditing" class="space-y-3">
          <UCard v-for="(p, i) in parkingDraft" :key="p.id ?? `new-${i}`">
            <div class="mb-3 flex items-center justify-between">
              <span class="font-medium">Vehicle {{ i + 1 }}</span>
              <UButton size="xs" color="error" variant="ghost" icon="lucide:trash-2" @click="parkingDraft.splice(i, 1)">Remove</UButton>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
              <UFormField label="Driver name" :error="perr(i, 'driver_name')"><UInput v-model="p.driver_name" class="w-full" /></UFormField>
              <UFormField label="Contact number" :error="perr(i, 'cp_number')"><UInput v-model="p.cp_number" class="w-full" /></UFormField>
              <UFormField label="Vehicle model" :error="perr(i, 'vehicle_model')"><UInput v-model="p.vehicle_model" class="w-full" /></UFormField>
              <UFormField label="Plate number" :error="perr(i, 'plate_number')"><UInput v-model="p.plate_number" class="w-full" /></UFormField>
              <UFormField label="Color" :error="perr(i, 'color')"><UInput v-model="p.color" class="w-full" /></UFormField>
            </div>
          </UCard>
          <UButton size="sm" variant="subtle" color="neutral" icon="lucide:plus" @click="parkingDraft.push(blankVehicle())">Add vehicle</UButton>
          <UAlert v-if="parkingError" color="error" variant="subtle" :title="parkingError" />
        </div>

        <!-- View mode -->
        <div v-else-if="parkingRow?.parking?.length" class="space-y-3">
          <UCard v-for="(p, i) in parkingRow.parking" :key="p.id">
            <div class="mb-2 flex items-center justify-between">
              <span class="font-medium">Vehicle {{ i + 1 }}</span>
              <UButton
                size="xs" color="neutral" variant="ghost"
                :icon="copiedKey === p.id ? 'lucide:check' : 'lucide:copy'"
                @click="copy(vehicleText(p, i), p.id)"
              >{{ copiedKey === p.id ? 'Copied' : 'Copy' }}</UButton>
            </div>
            <dl class="grid grid-cols-[8rem_1fr] gap-y-1 text-sm">
              <dt class="text-muted">Driver</dt><dd>{{ p.driver_name }}</dd>
              <dt class="text-muted">Contact number</dt><dd>{{ p.cp_number }}</dd>
              <dt class="text-muted">Vehicle model</dt><dd>{{ p.vehicle_model }}</dd>
              <dt class="text-muted">Plate number</dt><dd>{{ p.plate_number }}</dd>
              <dt class="text-muted">Color</dt><dd>{{ p.color }}</dd>
            </dl>
          </UCard>
        </div>
        <p v-else class="text-sm text-muted">No vehicle details available.</p>
      </template>

      <template #footer>
        <div v-if="parkingEditing" class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="outline" @click="parkingEditing = false">Cancel</UButton>
          <UButton :loading="parkingSaving" @click="saveParking">Save parking</UButton>
        </div>
        <div v-else class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="outline" @click="parkingOpen = false">Close</UButton>
          <UButton color="neutral" variant="subtle" icon="lucide:pencil" @click="startParkingEdit">Edit</UButton>
          <UButton
            v-if="parkingRow?.parking?.length"
            :icon="copiedKey === 'all' ? 'lucide:check' : 'lucide:copy'"
            @click="copy(allParkingText(parkingRow), 'all')"
          >{{ copiedKey === 'all' ? 'Copied' : 'Copy all details' }}</UButton>
        </div>
      </template>
    </UModal>
  </div>
</template>