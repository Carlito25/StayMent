<script setup>
import CrudPage from '../components/CrudPage.vue'
import { peso } from '../lib/api'

const fields = [
  { key: 'name', label: 'Name' },
  { key: 'rates', label: 'Price (PHP)', type: 'number', format: peso },
]
</script>

<template>
  <CrudPage title="Rates" noun="rate" endpoint="/rates" :fields="fields" :blank="{ name: '', rates: 0 }" />
</template>
