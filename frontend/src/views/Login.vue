<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, setToken } from '../lib/api'

const route = useRoute()
const router = useRouter()
const slug = route.params.slug

const business = ref(null)
const form = ref({ login: '', password: '' })
const error = ref('')
const busy = ref(false)

onMounted(async () => {
  try {
    business.value = await api(`/tenants/${slug}`, { tenant: '' })
  } catch {
    router.replace('/')
  }
})

async function submit() {
  busy.value = true
  error.value = ''
  try {
    const { token } = await api('/login', { method: 'POST', body: form.value })
    setToken(token)
    router.push(`/${slug}/admin`)
  } catch (e) {
    error.value = e.errors.login?.[0] || e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <main
    class="grid min-h-screen place-items-center bg-cover bg-center px-4"
    :style="business?.background_image ? { backgroundImage: `url(${business.background_image})` } : {}"
  >
    <UCard class="w-full max-w-sm">
      <div class="mb-6 flex items-center gap-3">
        <img v-if="business?.logo" :src="business.logo" :alt="business.business_name" class="h-10" />
        <h1 class="text-xl font-semibold">{{ business?.business_name || 'Admin login' }}</h1>
      </div>

      <form class="space-y-4" @submit.prevent="submit">
        <UFormField label="Username or email">
          <UInput v-model="form.login" class="w-full" autocomplete="username" autofocus />
        </UFormField>
        <UFormField label="Password">
          <UInput v-model="form.password" type="password" class="w-full" autocomplete="current-password" />
        </UFormField>
        <UAlert v-if="error" color="error" variant="subtle" :title="error" />
        <UButton type="submit" block :loading="busy">Log in</UButton>
      </form>

      <p class="mt-4 text-sm text-muted">
        <RouterLink to="/" class="underline">Choose a different business</RouterLink>
      </p>
    </UCard>
  </main>
</template>
