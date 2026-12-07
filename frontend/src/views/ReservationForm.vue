<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api, peso } from '../lib/api'

const route = useRoute()
const slug = route.params.slug
const business = ref(null)
const rates = ref([])
const done = ref(false)
const busy = ref(false)
const error = ref('')
const fieldErrors = ref({})

const STANDARD_IN = '19:00'   // 7:00 PM
const STANDARD_OUT = '17:00'  // 5:00 PM
const FLEXIBLE_FEE = 100

const blank = () => ({
  first_name: '', last_name: '', email: '', contact_number: '', facebook_link: '',
  rate_id: null, datetime_of_check_in: '', datetime_of_check_out: '',
  check_in_date: '', check_out_date: '',   // UI only, not sent to the API
  flexible_time: false,                    // sent to the API
  number_of_pax: 2, pool_access_count: null,
  payment_type_made: 'downpayment', total_amount_paid: 0,
  guests: [], parking: [],
})
const form = reactive(blank())

const paxOptions = [1, 2, 3, 4].map((n) => ({ label: `${n} guest${n > 1 ? 's' : ''}`, value: n }))
const paymentOptions = [
  { label: 'Downpayment', value: 'downpayment' },
  { label: 'Downpayment + security deposit', value: 'downpayment + security_deposit' },
]
const rateOptions = computed(() => rates.value.map((r) => ({ label: `${r.name} — ${peso(r.rates)}`, value: r.id })))

onMounted(async () => {
  business.value = await api(`/tenants/${slug}`, { tenant: '' }).catch(() => null)
  rates.value = await api('/rates').catch(() => [])
})

// Default check-out to the day after check-in
watch(() => form.check_in_date, (d) => {
  if (!d) return
  if (!form.check_out_date || form.check_out_date <= d) {
    const next = new Date(`${d}T00:00`)
    next.setDate(next.getDate() + 1)
    form.check_out_date = [
      next.getFullYear(),
      String(next.getMonth() + 1).padStart(2, '0'),
      String(next.getDate()).padStart(2, '0'),
    ].join('-')
  }
})

// Standard mode: the date pickers always drive the datetimes, fixed at 7:00 PM / 5:00 PM.
// This also runs when flexible is unchecked, so the times snap back to the defaults.
// In flexible mode the datetime pickers are free, so this does nothing.
watch(
  () => [form.check_in_date, form.check_out_date, form.flexible_time],
  () => {
    if (form.flexible_time) return
    form.datetime_of_check_in = form.check_in_date ? `${form.check_in_date}T${STANDARD_IN}` : ''
    form.datetime_of_check_out = form.check_out_date ? `${form.check_out_date}T${STANDARD_OUT}` : ''
  },
  { immediate: true },
)

// Unchecking flexible: keep the dates the guest picked, discard any custom times
watch(() => form.flexible_time, (on) => {
  if (on) return
  if (form.datetime_of_check_in) form.check_in_date = form.datetime_of_check_in.slice(0, 10)
  if (form.datetime_of_check_out) form.check_out_date = form.datetime_of_check_out.slice(0, 10)
})

// Arriving from the availability calendar: /reserve?date=2026-12-04 preselects check-in
// (check-out then defaults to the next day through the watcher above)
const picked = String(route.query.date || '')
if (/^\d{4}-\d{2}-\d{2}$/.test(picked)) form.check_in_date = picked

const err = (key) => fieldErrors.value[key]?.[0]

async function submit() {
  busy.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    const { check_in_date, check_out_date, ...rest } = form
    await api('/reservations', {
      method: 'POST',
      body: {
        ...rest,
        pool_access_count: form.pool_access_count || null,
        facebook_link: form.facebook_link || null,
      },
    })
    done.value = true
  } catch (e) {
    error.value = e.message
    fieldErrors.value = e.errors
  } finally {
    busy.value = false
  }
}

function again() {
  Object.assign(form, blank())
  done.value = false
}
</script>

<template>
  <main class="mx-auto max-w-2xl px-6 py-12">
    <header class="mb-8 flex items-center gap-3">
      <img v-if="business?.logo" :src="business.logo" :alt="business.business_name" class="h-10" />
      <div>
        <h1 class="text-3xl font-semibold tracking-tight">Reserve your stay</h1>
        <p class="text-muted">{{ business?.business_name }}</p>
      </div>
      <UButton :to="`/${slug}/availability`" color="neutral" variant="outline" class="ml-auto">Check availability</UButton>
    </header>

    <UAlert
      v-if="done"
      color="success" variant="subtle" title="Reservation received"
      description="We'll review your payment and contact you using the details you gave."
      :actions="[{ label: 'Make another reservation', onClick: again }]"
    />

    <form v-else class="space-y-8" @submit.prevent="submit">
      <section class="space-y-4">
        <h2 class="text-lg font-medium">Who is booking</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <UFormField label="First name" :error="err('first_name')"><UInput v-model="form.first_name" class="w-full" /></UFormField>
          <UFormField label="Last name" :error="err('last_name')"><UInput v-model="form.last_name" class="w-full" /></UFormField>
          <UFormField label="Email" :error="err('email')"><UInput v-model="form.email" type="email" class="w-full" /></UFormField>
          <UFormField label="Contact number" :error="err('contact_number')"><UInput v-model="form.contact_number" class="w-full" /></UFormField>
        </div>
        <UFormField label="Facebook profile link" :error="err('facebook_link')"><UInput v-model="form.facebook_link" class="w-full" /></UFormField>
      </section>

      <section class="space-y-4">
        <h2 class="text-lg font-medium">Your stay</h2>
        <UFormField label="Rate" :error="err('rate_id')" :hint="rates.length ? '' : 'No rates are available yet.'">
          <USelect v-model="form.rate_id" :items="rateOptions" placeholder="Choose a rate" class="w-full" />
        </UFormField>

        <UCheckbox
          v-model="form.flexible_time"
          :label="`There is a ${peso(FLEXIBLE_FEE)} flexible fee`"
          description="Standard check-in is 7:00 PM and check-out is 5:00 PM. Check this to choose your own times."
        />

        <div v-if="!form.flexible_time" class="grid gap-4 sm:grid-cols-2">
          <UFormField label="Check-in date (7:00 PM)" :error="err('datetime_of_check_in')">
            <UInput v-model="form.check_in_date" type="date" class="w-full" />
          </UFormField>
          <UFormField label="Check-out date (5:00 PM)" :error="err('datetime_of_check_out')">
            <UInput v-model="form.check_out_date" type="date" class="w-full" />
          </UFormField>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2">
          <UFormField label="Check-in" :error="err('datetime_of_check_in')">
            <UInput v-model="form.datetime_of_check_in" type="datetime-local" class="w-full" />
          </UFormField>
          <UFormField label="Check-out" :error="err('datetime_of_check_out')">
            <UInput v-model="form.datetime_of_check_out" type="datetime-local" class="w-full" />
          </UFormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <UFormField label="Number of guests" :error="err('number_of_pax')"><USelect v-model="form.number_of_pax" :items="paxOptions" class="w-full" /></UFormField>
          <UFormField label="Pool access (people)" :error="err('pool_access_count')"><UInput v-model.number="form.pool_access_count" type="number" min="0" class="w-full" /></UFormField>
        </div>
      </section>

      <section class="space-y-3">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-medium">Guest names</h2>
          <UButton size="sm" variant="subtle" color="neutral" icon="lucide:plus" @click="form.guests.push({ guest_name: '' })">Add guest</UButton>
        </div>
        <div v-for="(g, i) in form.guests" :key="i" class="flex gap-2">
          <UInput v-model="g.guest_name" placeholder="Full name" class="flex-1" />
          <UButton color="neutral" variant="ghost" icon="lucide:x" aria-label="Remove guest" @click="form.guests.splice(i, 1)" />
        </div>
      </section>

      <section class="space-y-3">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-medium">Parking</h2>
          <UButton size="sm" variant="subtle" color="neutral" icon="lucide:plus"
            @click="form.parking.push({ driver_name: '', vehicle_model: '', plate_number: '', color: '', cp_number: '' })">Add vehicle</UButton>
        </div>
        <UCard v-for="(p, i) in form.parking" :key="i">
          <div class="grid gap-3 sm:grid-cols-2">
            <UInput v-model="p.driver_name" placeholder="Driver name" />
            <UInput v-model="p.cp_number" placeholder="Driver's contact number" />
            <UInput v-model="p.vehicle_model" placeholder="Vehicle model" />
            <UInput v-model="p.plate_number" placeholder="Plate number" />
            <UInput v-model="p.color" placeholder="Color" />
            <UButton color="error" variant="ghost" @click="form.parking.splice(i, 1)">Remove vehicle</UButton>
          </div>
        </UCard>
      </section>

      <section class="space-y-4">
        <h2 class="text-lg font-medium">Payment</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <UFormField label="What you paid" :error="err('payment_type_made')"><USelect v-model="form.payment_type_made" :items="paymentOptions" class="w-full" /></UFormField>
          <UFormField label="Total amount paid (PHP)" :error="err('total_amount_paid')"><UInput v-model.number="form.total_amount_paid" type="number" min="0" step="0.01" class="w-full" /></UFormField>
        </div>
      </section>

      <UAlert v-if="error" color="error" variant="subtle" :title="error" />
      <UButton type="submit" size="lg" :loading="busy">Submit reservation</UButton>
    </form>
  </main>
</template>