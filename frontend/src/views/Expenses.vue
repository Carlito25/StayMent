<script setup>
import CrudPage from '../components/CrudPage.vue'
import { peso } from '../lib/api'

const fields = [
  { key: 'expense_date', label: 'Date', type: 'date' },
  { key: 'name', label: 'Name' },
  { key: 'amount', label: 'Amount (PHP)', type: 'number', format: peso },
  { key: 'reference_no', label: 'Reference no.' },
  { key: 'notes', label: 'Notes', type: 'textarea' },
]
const blank = { expense_date: new Date().toISOString().slice(0, 10), name: '', amount: 0, reference_no: '', notes: '' }
</script>

<template>
  <CrudPage title="Expenses" noun="expense" endpoint="/expenses" :fields="fields" :blank="blank" />
</template>
