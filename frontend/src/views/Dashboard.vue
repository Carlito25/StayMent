<script setup>
import { ref, watch, onMounted } from 'vue'
import { api, peso } from '../lib/api'

const month = ref(new Date().toISOString().slice(0, 7))
const data = ref(null)
const error = ref('')

async function load() {
  error.value = ''
  try {
    data.value = await api('/dashboard', { query: { month: month.value } })
  } catch (e) {
    error.value = e.message
  }
}
onMounted(load)
watch(month, load)
</script>

<template>
  <div class="space-y-8">
    <div class="flex items-end justify-between">
      <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
      <UFormField label="Month"><UInput v-model="month" type="month" /></UFormField>
    </div>

    <UAlert v-if="error" color="error" variant="subtle" :title="error" />

    <template v-if="data">
      <section class="grid gap-6 md:grid-cols-3">
        <div>
          <p class="text-sm text-muted">Income</p>
          <p class="text-3xl font-semibold">{{ peso(data.income.total) }}</p>
          <p class="text-sm text-muted">{{ peso(data.income.reservations) }} reservations + {{ peso(data.income.addons) }} add-ons</p>
        </div>
        <div>
          <p class="text-sm text-muted">Expenses</p>
          <p class="text-3xl font-semibold">{{ peso(data.expenses.total) }}</p>
          <p class="text-sm text-muted">{{ peso(data.expenses.actual) }} logged + {{ peso(data.expenses.fixed) }} fixed</p>
        </div>
        <div>
          <p class="text-sm text-muted">Net</p>
          <p class="text-3xl font-semibold" :class="data.net < 0 ? 'text-error' : 'text-primary'">{{ peso(data.net) }}</p>
        </div>
      </section>

      <section>
        <h2 class="mb-2 text-lg font-medium">Needs attention</h2>
        <ul class="text-sm">
          <li>{{ data.needs_attention.pending_approval }} reservations waiting for payment approval</li>
          <li>{{ data.needs_attention.sd_unpaid }} on-going reservations with unpaid security deposit</li>
          <li>{{ data.needs_attention.gaf_incomplete }} with incomplete guest forms</li>
          <li>{{ data.needs_attention.passcode_incomplete }} with passcode not completed</li>
        </ul>
      </section>

      <section>
        <h2 class="mb-2 text-lg font-medium">Fixed expenses counted this month</h2>
        <p v-if="!data.fixed_items.length" class="text-sm text-muted">No fixed expenses were active this month.</p>
        <table v-else class="w-full max-w-xl text-sm">
          <tbody>
            <tr v-for="i in data.fixed_items" :key="i.id" class="border-b border-default">
              <td class="py-2">{{ i.name }}</td>
              <td class="py-2 text-muted">{{ peso(i.amount) }} {{ i.frequency.replace('_', '-') }}</td>
              <td class="py-2 text-right">{{ peso(i.monthly_equivalent) }}/mo</td>
            </tr>
          </tbody>
        </table>
      </section>
    </template>
  </div>
</template>
