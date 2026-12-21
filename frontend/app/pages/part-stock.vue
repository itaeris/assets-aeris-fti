<script setup lang="ts">
import type { Part } from '~/types/operations'

const { apiBase, version, send, toast } = useOperations()
const search = ref('')
const open = ref(false)
const editing = ref<Part | null>(null)
const form = reactive({ name: '', serial: '', category: 'RAM', spec: '', quantity: 1, location: 'Warehouse', notes: '' })

const { data, status } = useApiFetch<{ data: Part[] }>(`${apiBase}/parts`, {
  lazy: true,
  server: false,
  query: computed(() => ({ search: search.value || undefined })),
  watch: [version, search]
})

function startCreate() {
  editing.value = null
  Object.assign(form, { name: '', serial: '', category: 'RAM', spec: '', quantity: 1, location: 'Warehouse', notes: '' })
  open.value = true
}

function startEdit(part: Part) {
  editing.value = part
  Object.assign(form, { name: part.name, serial: part.serial ?? '', category: part.category, spec: part.spec ?? '', quantity: part.quantity, location: part.location ?? '', notes: part.notes ?? '' })
  open.value = true
}

async function save() {
  if (editing.value) await send(`/parts/${editing.value.id}`, { method: 'PUT', body: form })
  else await send('/parts', { method: 'POST', body: form })
  toast.add({ title: 'Suku cadang disimpan', color: 'success' })
  open.value = false
}

async function remove(part: Part) {
  await send(`/parts/${part.id}`, { method: 'DELETE' })
  toast.add({ title: 'Suku cadang dipindahkan ke Trash Bin', color: 'success' })
}

useSeoMeta({ title: 'Part Stock · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Part Stock</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Part Stock</h1>
        <p class="mt-1 text-sm text-muted">Suku cadang cadangan sebelum dipasang ke perangkat karyawan.</p>
      </div>
      <UButton icon="i-lucide-plus" label="Tambah part" @click="startCreate" />
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.data.length ?? 0 }} jenis part</p>
        <UInput v-model="search" icon="i-lucide-search" placeholder="Cari part, serial, kategori..." class="w-full sm:ms-auto sm:w-72" />
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Part</th>
              <th class="px-4 py-3.5 font-semibold">Serial number</th>
              <th class="px-4 py-3.5 font-semibold">Kategori</th>
              <th class="px-4 py-3.5 font-semibold">Spesifikasi</th>
              <th class="px-4 py-3.5 font-semibold">Qty</th>
              <th class="px-4 py-3.5 font-semibold">Lokasi</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="7" class="px-4 py-12 text-center text-dimmed">Belum ada suku cadang.</td>
            </tr>
            <tr v-for="part in data?.data" :key="part.id" class="border-b border-default last:border-0 hover:bg-elevated">
              <td class="px-4 py-3">
                <div class="font-medium">{{ part.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ part.code }}</div>
              </td>
              <td class="px-4 py-3 font-mono text-xs">{{ part.serial || '-' }}</td>
              <td class="px-4 py-3">{{ part.category }}</td>
              <td class="px-4 py-3 text-muted">{{ part.spec || '-' }}</td>
              <td class="px-4 py-3 font-medium">{{ part.quantity }}</td>
              <td class="px-4 py-3">{{ part.location || '-' }}</td>
              <td class="px-4 py-3 text-right">
                <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" @click="startEdit(part)" />
                <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" @click="remove(part)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal v-model:open="open" :title="editing ? 'Edit part' : 'Tambah part'">
      <template #body>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
          <UFormField label="Nama" required class="sm:col-span-2"><UInput v-model="form.name" class="w-full" /></UFormField>
          <UFormField label="Serial number" required class="sm:col-span-2"><UInput v-model="form.serial" required class="w-full font-mono" /></UFormField>
          <UFormField label="Kategori"><USelect v-model="form.category" :items="partCategories" class="w-full" /></UFormField>
          <UFormField label="Jumlah"><UInput v-model.number="form.quantity" type="number" min="0" class="w-full" /></UFormField>
          <UFormField label="Spesifikasi" class="sm:col-span-2"><UInput v-model="form.spec" class="w-full" /></UFormField>
          <UFormField label="Lokasi"><USelect v-model="form.location" :items="locationItems(form.location)" class="w-full" /></UFormField>
          <UFormField label="Catatan"><UInput v-model="form.notes" class="w-full" /></UFormField>
          <div class="flex justify-end gap-2 sm:col-span-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
