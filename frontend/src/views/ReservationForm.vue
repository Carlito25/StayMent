<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import { api, peso } from '../lib/api'

const slug = useRoute().params.slug
const business = ref(null)
const rates = ref([])
const done = ref(false)
const busy = ref(false)
const error = ref('')
const fieldErrors = ref({})

const blank = () => ({
  first_name: '', last_name: '', email: '', contact_number: '', facebook_link: '',
  rate_id: null, datetime_of_check_in: '', datetime_of_check_out: '',
  number_of_pax: 2, pool_access_count: null,
  payment_type_made: 'downpayment', total_amount_paid: 0, with_surprise_package: false,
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

const err = (key) => fieldErrors.value[key]?.[0]

async function submit() {
  busy.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    await api('/reservations', {
      method: 'POST',
      body: { ...form, pool_access_count: form.pool_access_count || null, facebook_link: form.facebook_link || null },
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
        <div class="grid gap-4 sm:grid-cols-2">
          <UFormField label="Check-in" :error="err('datetime_of_check_in')"><UInput v-model="form.datetime_of_check_in" type="datetime-local" class="w-full" /></UFormField>
          <UFormField label="Check-out" :error="err('datetime_of_check_out')"><UInput v-model="form.datetime_of_check_out" type="datetime-local" class="w-full" /></UFormField>
          <UFormField label="Number of guests" :error="err('number_of_pax')"><USelect v-model="form.number_of_pax" :items="paxOptions" class="w-full" /></UFormField>
          <UFormField label="Pool access (people)" :error="err('pool_access_count')"><UInput v-model.number="form.pool_access_count" type="number" min="0" class="w-full" /></UFormField>
        </div>
        <USwitch v-model="form.with_surprise_package" label="Add a surprise package" />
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
