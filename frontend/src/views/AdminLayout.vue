<script setup>
import { useRoute, useRouter } from 'vue-router'
import { api, clearToken } from '../lib/api'

const route = useRoute()
const router = useRouter()
const base = `/${route.params.slug}/admin`

const items = [
  { label: 'Dashboard', to: `${base}/dashboard`, icon: 'lucide:layout-dashboard' },
  { label: 'Reservations', to: `${base}/reservations`, icon: 'lucide:calendar-check' },
  { label: 'Expenses', to: `${base}/expenses`, icon: 'lucide:receipt' },
  { label: 'Fixed expenses', to: `${base}/fixed-expenses`, icon: 'lucide:repeat' },
  { label: 'Rates', to: `${base}/rates`, icon: 'lucide:tag' },
  { label: 'Calendar', to: `${base}/calendar`, icon: 'lucide:calendar-days' },
]

async function logout() {
  await api('/logout', { method: 'POST' }).catch(() => {})
  clearToken()
  router.push(`/${route.params.slug}/login`)
}
</script>

<template>
  <div class="min-h-screen">
    <header class="border-b border-default">
      <UContainer class="flex items-center justify-between gap-4 py-2">
        <UNavigationMenu :items="items" class="-mx-2" />
        <UButton color="neutral" variant="ghost" @click="logout">Log out</UButton>
      </UContainer>
    </header>
    <UContainer class="py-8"><RouterView /></UContainer>
  </div>
</template>
