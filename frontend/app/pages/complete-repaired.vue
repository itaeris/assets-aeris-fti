<script setup lang="ts">
import type { Repair } from '~/types/operations'
import { formatDate, rupiah } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const editing = ref<Repair | null>(null)
const form = reactive({
  vendor: '',
  started_on: '',
  estimated_done_on: '',
  completed_on: '',
  paid_on: '',
  cost: 0,
  notes: ''
})

const { data, status } = useApiFetch<{ data: Repair[] }>(`${apiBase}/repairs`, {
  lazy: true,
  server: false,
  query: { scope: 'completed' },
  watch: [version]
})

function startEdit(row: Repair) {
  editing.value = row
  form.vendor = row.vendor
  form.started_on = row.started_on
  form.estimated_done_on = row.estimated_done_on ?? ''
  form.completed_on = row.completed_on ?? ''
  form.paid_on = row.paid_on ?? ''
  form.cost = row.cost
  form.notes = row.notes ?? ''
}

async function save() {
  if (!editing.value) return
  if (!form.notes.trim()) {
    toast.add({ title: 'Catatan kerusakan wajib diisi.', color: 'error' })
    return
  }

  await send(`/repairs/${editing.value.id}`, {
    method: 'PUT',
    body: {
      vendor: form.vendor,
      started_on: form.started_on,
      estimated_done_on: form.estimated_done_on || null,
      completed_on: form.completed_on,
      paid_on: form.paid_on || null,
      cost: form.cost,
      notes: form.notes.trim()
    }
  })
  toast.add({ title: 'Arsip perbaikan diperbarui', color: 'success' })
  editing.value = null
}

useSeoMeta({ title: 'Complete Repaired · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div>
      <p class="text-xs text-dimmed">Beranda / Complete Repaired</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Complete Repaired</h1>
      <p class="mt-1 text-sm text-muted">Arsip perangkat yang sudah selesai diperbaiki.</p>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Vendor</th>
              <th class="px-4 py-3.5 font-semibold">Selesai</th>
              <th class="px-4 py-3.5 font-semibold">Dibayar</th>
              <th class="px-4 py-3.5 text-right font-semibold">Total biaya</th>
              <th class="px-4 py-3.5 font-semibold">Catatan kerusakan</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="7" class="px-4 py-12 text-center text-dimmed">Belum ada arsip perbaikan.</td>
            </tr>
            <tr v-for="row in data?.data" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">
                <div class="font-medium">{{ row.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ row.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ row.vendor }}</td>
              <td class="px-4 py-3">{{ formatDate(row.completed_on) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.paid_on) }}</td>
              <td class="px-4 py-3 text-right font-medium">{{ rupiah.format(row.cost) }}</td>
              <td class="max-w-56 truncate px-4 py-3 text-muted">{{ row.notes || '-' }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center justify-end">
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" @click="startEdit(row)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal :open="!!editing" title="Edit arsip perbaikan" @update:open="value => { if (!value) editing = null }">
      <template #body>
        <form class="grid gap-4" @submit.prevent="save">
          <UFormField label="Vendor" required><UInput v-model="form.vendor" class="w-full" /></UFormField>
          <UFormField label="Tanggal mulai"><AppDatePicker v-model="form.started_on" /></UFormField>
          <UFormField label="Perkiraan selesai"><AppDatePicker v-model="form.estimated_done_on" clearable /></UFormField>
          <UFormField label="Tanggal selesai" required><AppDatePicker v-model="form.completed_on" /></UFormField>
          <UFormField label="Tanggal bayar"><AppDatePicker v-model="form.paid_on" clearable /></UFormField>
          <UFormField label="Total biaya"><UInput v-model.number="form.cost" type="number" min="0" class="w-full" :disabled="editing?.warranty_covered" /></UFormField>
          <UFormField label="Catatan kerusakan" required>
            <UTextarea v-model="form.notes" :rows="3" class="w-full" placeholder="Jelaskan kerusakan perangkat" />
          </UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="editing = null" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
