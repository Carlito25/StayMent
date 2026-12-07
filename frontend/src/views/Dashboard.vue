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
const fmtDate = (d) => new Date(d).toLocaleDateString('en-PH', { dateStyle: 'medium', timeZone: 'UTC' })
const statusColor = { pending: 'warning', 'on-going': 'info', completed: 'success', cancelled: 'error', no_show: 'neutral' }
const statusLabel = { pending: 'Pending', 'on-going': 'On-going', completed: 'Completed', cancelled: 'Cancelled', no_show: 'No show' }
const isCounted = (s) => !['cancelled', 'pending'].includes(s)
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

      <div class="grid gap-8 lg:grid-cols-2">
        <!-- Row 1: fixed expenses | logged expenses -->
        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <template #header>
            <div class="flex items-baseline justify-between">
              <h2 class="text-lg font-medium">Fixed expenses</h2>
              <span class="text-sm text-muted">{{ peso(data.expenses.fixed) }}</span>
            </div>
          </template>
          <p v-if="!data.fixed_items.length" class="p-6 text-sm text-muted">No fixed expenses were active this month.</p>
          <div v-else class="max-h-96 overflow-y-auto">
            <table class="w-full text-sm">
              <tbody class="divide-y divide-default">
                <tr v-for="i in data.fixed_items" :key="i.id" class="hover:bg-elevated/50">
                  <td class="px-6 py-3 font-medium">{{ i.name }}</td>
                  <td class="px-3 py-3 text-muted">{{ peso(i.amount) }} {{ i.frequency.replace('_', '-') }}</td>
                  <td class="px-6 py-3 text-right tabular-nums">{{ peso(i.monthly_equivalent) }}/mo</td>
                </tr>
              </tbody>
            </table>
          </div>
        </UCard>

        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <template #header>
            <div class="flex items-baseline justify-between">
              <h2 class="text-lg font-medium">Logged expenses</h2>
              <span class="text-sm text-muted">{{ peso(data.expenses.actual) }}</span>
            </div>
          </template>
          <p v-if="!data.actual_items?.length" class="p-6 text-sm text-muted">No expenses were logged this month.</p>
          <div v-else class="max-h-96 overflow-y-auto">
            <table class="w-full text-sm">
              <tbody class="divide-y divide-default">
                <tr v-for="i in data.actual_items" :key="i.id" class="hover:bg-elevated/50">
                  <td class="px-6 py-3 font-medium">{{ i.name }}</td>
                  <td class="px-3 py-3 text-muted whitespace-nowrap">{{ i.expense_date }}</td>
                  <td class="px-6 py-3 text-right tabular-nums">{{ peso(i.amount) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </UCard>

        <!-- Row 2: logged income | reservations -->
        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <template #header>
            <div class="flex items-baseline justify-between">
              <h2 class="text-lg font-medium">Logged income</h2>
              <span class="text-sm text-muted">{{ peso(data.income.addons) }}</span>
            </div>
          </template>
          <p v-if="!data.income_items?.length" class="p-6 text-sm text-muted">No income was logged this month.</p>
          <div v-else class="max-h-96 overflow-y-auto">
            <table class="w-full text-sm">
              <tbody class="divide-y divide-default">
                <tr v-for="i in data.income_items" :key="i.id" class="hover:bg-elevated/50">
                  <td class="px-6 py-3">
                    <div class="font-medium">{{ i.name }}</div>
                    <div v-if="i.notes" class="mt-0.5 text-xs text-muted">{{ i.notes }}</div>
                  </td>
                  <td class="px-3 py-3 text-muted whitespace-nowrap">{{ i.income_date }}</td>
                  <td class="px-6 py-3 text-right tabular-nums">{{ peso(i.amount) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </UCard>

        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <template #header>
            <div class="flex items-baseline justify-between">
              <h2 class="text-lg font-medium">Reservations</h2>
              <span class="text-sm text-muted">{{ peso(data.income.reservations) }}</span>
            </div>
            <p class="mt-1 text-xs text-muted">Cancelled and pending bookings are listed but not counted in the total.</p>
          </template>
          <p v-if="!data.reservation_items?.length" class="p-6 text-sm text-muted">No reservations this month.</p>
          <div v-else class="max-h-96 overflow-y-auto">
            <table class="w-full text-sm">
              <tbody class="divide-y divide-default">
                <tr v-for="r in data.reservation_items" :key="r.id" class="hover:bg-elevated/50">
                  <td class="px-6 py-3 font-medium">{{ r.first_name }} {{ r.last_name }}</td>
                  <td class="px-3 py-3 text-muted whitespace-nowrap">{{ fmtDate(r.datetime_of_check_in) }}</td>
                  <td class="px-3 py-3">
                    <UBadge :color="statusColor[r.status] ?? 'neutral'" variant="subtle" size="sm">
                      {{ statusLabel[r.status] ?? r.status }}
                    </UBadge>
                  </td>
                  <td
                    class="px-6 py-3 text-right tabular-nums"
                    :class="isCounted(r.status) ? '' : 'text-muted line-through'"
                  >{{ peso(r.total_amount_paid) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </UCard>
      </div>
    </template>
  </div>
</template>
