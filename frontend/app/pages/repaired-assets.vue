<script setup lang="ts">
import type { Asset, Page } from '~/types/inventory'
import type { Repair } from '~/types/operations'
import { formatDate, repairStatusLabel, rupiah } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { current, list } = useAppSettings()
const open = ref(false)
const completing = ref<Repair | null>(null)
const form = reactive({
  asset_id: undefined as number | undefined,
  vendor: '',
  started_on: new Date().toISOString().slice(0, 10),
  estimated_done_on: '',
  cost: '' as number | string,
  status: 'Dalam proses',
  notes: ''
})
const draft = useFormDraft('repair-create-draft', form, () => open.value)

function startCreate() {
  if (!draft.restore()) {
    form.asset_id = undefined
    form.vendor = ''
    form.started_on = new Date().toISOString().slice(0, 10)
    form.estimated_done_on = ''
    form.cost = ''
    form.status = current().lists.repair_statuses[0] ?? 'Dalam proses'
    form.notes = ''
  }
  open.value = true
}
const completeForm = reactive({
  completed_on: new Date().toISOString().slice(0, 10),
  paid_on: new Date().toISOString().slice(0, 10),
  cost: '' as number | string,
  condition: 'Baik'
})

const { data, status } = useApiFetch<{ data: Repair[] }>(`${apiBase}/repairs`, { lazy: true, server: false, query: { scope: 'open' }, watch: [version] })
const { data: stock } = useApiFetch<Page<Asset>>(`${apiBase}/assets`, { lazy: true, server: false, query: { per_page: 100 }, watch: [version] })
const assetItems = computed(() => (stock.value?.data ?? []).filter(asset => asset.placement !== 'repair').map(asset => ({
  label: `${asset.name} · ${asset.code}`,
  description: [asset.serial, asset.barcode, asset.assigned_to].filter(Boolean).join(' · '),
  value: asset.id
})))

async function save() {
  if (!form.notes.trim()) {
    toast.add({ title: 'Catatan kerusakan wajib diisi.', color: 'error' })
    return
  }
  await send('/repairs', { method: 'POST', body: { ...form, cost: Number(String(form.cost).replace(/\D/g, '')) || 0, notes: form.notes.trim(), estimated_done_on: form.estimated_done_on || null } })
  toast.add({ title: 'Perbaikan dicatat', color: 'success' })
  open.value = false
  draft.clear()
}

async function complete() {
  if (!completing.value) return
  await send(`/repairs/${completing.value.id}/complete`, { method: 'POST', body: { ...completeForm, cost: Number(String(completeForm.cost).replace(/\D/g, '')) || 0 } })
  toast.add({ title: 'Perbaikan selesai', color: 'success' })
  completing.value = null
}

async function remove(row: Repair) {
  const ok = await confirmDelete({
    title: 'Hapus data perbaikan?',
    description: `${row.asset?.name || 'Perangkat'} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(`/repairs/${row.id}`, { method: 'DELETE' })
}

useSeoMeta({ title: 'Repaired Assets · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Repaired Assets</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Repaired Assets</h1>
        <p class="mt-1 text-sm text-muted">Perangkat yang sedang diperbaiki atau tidak bisa diperbaiki. Garansi membuat biaya Rp 0.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons menu="repaired-assets" />
        <UButton icon="i-lucide-plus" label="Kirim perbaikan" @click="startCreate" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[48rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Vendor</th>
              <th class="px-4 py-3.5 font-semibold">Mulai</th>
              <th class="px-4 py-3.5 font-semibold">Perkiraan selesai</th>
              <th class="px-4 py-3.5 font-semibold">Garansi</th>
              <th class="px-4 py-3.5 font-semibold">Biaya</th>
              <th class="px-4 py-3.5 font-semibold">Catatan kerusakan</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="8" class="px-4 py-12 text-center text-dimmed">Tidak ada perangkat dalam perbaikan.</td>
            </tr>
            <tr v-for="row in data?.data" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">
                <div class="font-medium">{{ row.asset.name }}</div>
                <div class="text-xs text-dimmed">{{ repairStatusLabel(row.status) }}</div>
              </td>
              <td class="px-4 py-3">{{ row.vendor }}</td>
              <td class="px-4 py-3">{{ formatDate(row.started_on) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.estimated_done_on) }}</td>
              <td class="px-4 py-3">{{ row.warranty_covered ? 'Masih garansi' : 'Tidak' }}</td>
              <td class="px-4 py-3">{{ rupiah.format(row.cost) }}</td>
              <td class="max-w-56 truncate px-4 py-3 text-muted">{{ row.notes || '-' }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center justify-end gap-1">
                  <UButton size="sm" label="Selesai" @click="completing = row; completeForm.cost = row.cost; completeForm.condition = current().default_condition" />
                  <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" aria-label="Hapus" @click="remove(row)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal v-model:open="open" title="Kirim perangkat ke servis" :dismissible="false">
      <template #body>
        <form class="grid gap-4" @submit.prevent="save">
          <UFormField label="Perangkat" required>
            <USelectMenu
              v-model="form.asset_id"
              :items="assetItems"
              value-key="value"
              :placeholder="assetItems.length ? 'Pilih perangkat' : 'Belum ada stok'"
              :disabled="!assetItems.length"
              :search-input="{ placeholder: 'Cari nama, kode, serial, barcode...' }"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Vendor" required><UInput v-model="form.vendor" class="w-full" /></UFormField>
          <UFormField label="Tanggal mulai"><AppDatePicker v-model="form.started_on" /></UFormField>
          <UFormField label="Perkiraan selesai"><AppDatePicker v-model="form.estimated_done_on" clearable /></UFormField>
          <UFormField label="Status"><CreatableSelect v-model="form.status" :options="repairStatuses" storage-key="repair-statuses" placeholder="Pilih atau tambah status" :clearable="false" deletable /></UFormField>
          <UFormField label="Estimasi biaya"><MoneyInput v-model="form.cost" placeholder="Ketik biaya" /></UFormField>
          <UFormField label="Catatan kerusakan" required>
            <UTextarea v-model="form.notes" :rows="3" class="w-full" placeholder="Jelaskan kerusakan perangkat" />
          </UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>

    <UModal :open="!!completing" title="Selesaikan perbaikan" @update:open="value => { if (!value) completing = null }">
      <template #body>
        <form class="grid gap-4" @submit.prevent="complete">
          <UFormField label="Tanggal selesai"><AppDatePicker v-model="completeForm.completed_on" /></UFormField>
          <UFormField label="Tanggal bayar"><AppDatePicker v-model="completeForm.paid_on" clearable /></UFormField>
          <UFormField label="Total biaya"><MoneyInput v-model="completeForm.cost" placeholder="Ketik biaya" :disabled="completing?.warranty_covered" /></UFormField>
          <UFormField label="Kondisi setelah servis"><USelect v-model="completeForm.condition" :items="list('conditions')" class="w-full" /></UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="completing = null" />
            <UButton type="submit" label="Tandai selesai" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
