<script setup>
import { ref, onMounted, h, resolveComponent } from 'vue'
import { api } from '../lib/api'


const props = defineProps({
  title: String,
  endpoint: String,
  noun: String,
  /** [{ key, label, type: 'text'|'number'|'date'|'textarea'|'select', options?, format? }] */
  fields: Array,
  blank: Object,
})

const UButton = resolveComponent('UButton')
const rows = ref([])
const open = ref(false)
const editing = ref(null)
const form = ref({ ...props.blank })
const error = ref('')
const fieldErrors = ref({})
const busy = ref(false)

const load = async () => (rows.value = await api(props.endpoint))
onMounted(load)

function openForm(row = null) {
  editing.value = row
  form.value = row ? Object.fromEntries(props.fields.map((f) => [f.key, row[f.key]])) : { ...props.blank }
  error.value = ''
  fieldErrors.value = {}
  open.value = true
}

async function save() {
  busy.value = true
  error.value = ''
  try {
    await api(editing.value ? `${props.endpoint}/${editing.value.id}` : props.endpoint, {
      method: editing.value ? 'PUT' : 'POST',
      body: form.value,
    })
    open.value = false
    await load()
  } catch (e) {
    error.value = e.message
    fieldErrors.value = e.errors
  } finally {
    busy.value = false
  }
}

async function remove(row) {
  if (!confirm(`Delete this ${props.noun}?`)) return
  await api(`${props.endpoint}/${row.id}`, { method: 'DELETE' })
  await load()
}

const columns = [
  ...props.fields
    .filter((f) => f.type !== 'textarea')
    .map((f) => ({ header: f.label, cell: ({ row }) => (f.format ? f.format(row.original[f.key]) : row.original[f.key]) })),
  {
    header: '',
    id: 'actions',
    cell: ({ row }) =>
      h('div', { class: 'flex justify-end gap-1' }, [
        h(UButton, { size: 'sm', color: 'neutral', variant: 'ghost', onClick: () => openForm(row.original) }, () => 'Edit'),
        h(UButton, { size: 'sm', color: 'error', variant: 'ghost', onClick: () => remove(row.original) }, () => 'Delete'),
      ]),
  },
]
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
      <UButton icon="lucide:plus" @click="openForm()">Add {{ noun }}</UButton>
    </div>

    <UTable :data="rows" :columns="columns" :ui="{ thead: 'z-0' }" class="rounded-lg border border-default" />
    <p v-if="!rows.length" class="text-sm text-muted">No {{ title.toLowerCase() }} yet. Add the first one.</p>

    <UModal v-model:open="open" :title="`${editing ? 'Edit' : 'Add'} ${noun}`">
      <template #body>
        <form class="space-y-4" @submit.prevent="save">
          <UFormField v-for="f in fields" :key="f.key" :label="f.label" :error="fieldErrors[f.key]?.[0]">
            <UTextarea v-if="f.type === 'textarea'" v-model="form[f.key]" class="w-full" />
            <USelect v-else-if="f.type === 'select'" v-model="form[f.key]" :items="f.options" class="w-full" />
            <UInput v-else v-model="form[f.key]" :type="f.type || 'text'" :step="f.type === 'number' ? '0.01' : undefined" class="w-full" />
          </UFormField>
          <UAlert v-if="error && !Object.keys(fieldErrors).length" color="error" variant="subtle" :title="error" />
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="ghost" @click="open = false">Cancel</UButton>
            <UButton type="submit" :loading="busy">Save {{ noun }}</UButton>
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
