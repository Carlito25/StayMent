<script setup>
import CrudPage from '../components/CrudPage.vue'
import { peso } from '../lib/api'

const frequencies = ['weekly', 'bi_weekly', 'monthly', 'quarterly', 'yearly']
const fields = [
  { key: 'name', label: 'Name' },
  { key: 'amount', label: 'Amount per period (PHP)', type: 'number', format: peso },
  { key: 'frequency', label: 'Frequency', type: 'select', options: frequencies, format: (v) => v.replace('_', '-') },
  { key: 'notes', label: 'Notes', type: 'textarea' },
]
</script>

<template>
  <div class="space-y-4">
    <CrudPage title="Fixed expenses" noun="fixed expense" endpoint="/fix-expenses" :fields="fields"
      :blank="{ name: '', amount: 0, frequency: 'monthly', notes: '' }" />
    <p class="text-sm text-muted">
      Deleting a fixed expense cancels it from the current month onward. Past months still include it.
    </p>
  </div>
</template>
