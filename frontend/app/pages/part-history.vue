<script setup lang="ts">
import type { Asset, Page } from '~/types/inventory'
import type { Part, PartInstallation } from '~/types/operations'
import { formatDate } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { user } = useAuth()
const open = ref(false)
const form = reactive({
  part_id: undefined as number | undefined,
  asset_id: undefined as number | undefined,
  quantity: 1,
  installed_on: new Date().toISOString().slice(0, 10),
  installed_by: '',
  notes: ''
})
const draft = useFormDraft('part-history-draft', form, () => open.value)

const { data, status } = useApiFetch<{ data: PartInstallation[] }>(`${apiBase}/part-installations`, { lazy: true, server: false, watch: [version] })
const { data: parts } = useApiFetch<{ data: Part[] }>(`${apiBase}/parts`, { lazy: true, server: false, watch: [version] })
const { data: assets } = useApiFetch<Page<Asset>>(`${apiBase}/assets`, { lazy: true, server: false, query: { per_page: 100 }, watch: [version] })

const partItems = computed(() => (parts.value?.data ?? []).map(part => ({ label: `${part.name} (${part.quantity})`, value: part.id })))
const assetItems = computed(() => (assets.value?.data ?? [])
  .filter(asset => ['stock', 'assigned', 'rented'].includes(asset.placement ?? ''))
  .map(asset => ({
    label: `${asset.name} · ${asset.assigned_to || (asset.placement === 'stock' ? 'Stok' : asset.code)}`,
    value: asset.id
  })))

function startCreate() {
  if (!draft.restore()) {
    form.part_id = undefined
    form.asset_id = undefined
    form.quantity = 1
    form.installed_on = new Date().toISOString().slice(0, 10)
    form.installed_by = user.value?.name ?? ''
    form.notes = ''
  }
  open.value = true
}

async function save() {
  await send('/part-installations', { method: 'POST', body: { ...form, part_id: form.part_id || null } })
  toast.add({ title: 'Pemasangan dicatat', color: 'success' })
  open.value = false
  draft.clear()
}

async function remove(row: PartInstallation) {
  const ok = await confirmDelete({
    title: 'Hapus riwayat part?',
    description: 'Riwayat ini akan dihapus dan stok part dikembalikan.'
  })
  if (!ok) return
  await send(`/part-installations/${row.id}`, { method: 'DELETE' })
  toast.add({ title: 'Riwayat dihapus, stok part dikembalikan', color: 'success' })
}

useSeoMeta({ title: 'Part History · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Part History</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Part History</h1>
        <p class="mt-1 text-sm text-muted">Riwayat pemasangan part ke laptop karyawan.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons menu="part-history" />
        <UButton icon="i-lucide-plus" label="Catat pemasangan" @click="startCreate" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Part</th>
              <th class="px-4 py-3.5 font-semibold">Dipasang di</th>
              <th class="px-4 py-3.5 font-semibold">Tanggal</th>
              <th class="px-4 py-3.5 font-semibold">Oleh</th>
              <th class="px-4 py-3.5 font-semibold">Catatan</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Belum ada riwayat pemasangan.</td>
            </tr>
            <tr
              v-for="row in data?.data"
              :key="row.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(`/asets/${encodeURIComponent(row.asset.category)}/${row.asset.id}`)"
            >
              <td class="px-4 py-3">{{ row.part ? `${row.part.name} × ${row.quantity}` : '-' }}</td>
              <td class="px-4 py-3">
                <div>{{ row.asset.name }}</div>
                <div class="text-xs text-dimmed">{{ row.asset.assigned_to || row.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ formatDate(row.installed_on) }}</td>
              <td class="px-4 py-3">{{ row.installed_by }}</td>
              <td class="px-4 py-3 text-muted">{{ row.notes || '-' }}</td>
              <td class="px-4 py-3 text-right" @click.stop>
                <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" @click="remove(row)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal v-model:open="open" title="Catat pemasangan part" :dismissible="false">
      <template #body>
        <form class="grid gap-4" @submit.prevent="save">
          <UFormField label="Part">
            <USelect
              v-model="form.part_id"
              :items="partItems"
              :placeholder="partItems.length ? 'Pilih part' : 'Belum ada stok'"
              :disabled="!partItems.length"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Laptop / perangkat" required>
            <USelectMenu
              v-model="form.asset_id"
              :items="assetItems"
              value-key="value"
              :placeholder="assetItems.length ? 'Pilih laptop atau perangkat' : 'Belum ada stok'"
              :disabled="!assetItems.length"
              :search-input="{ placeholder: 'Cari laptop atau perangkat' }"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Jumlah"><UInput v-model.number="form.quantity" type="number" min="1" class="w-full" /></UFormField>
          <UFormField label="Tanggal pasang"><AppDatePicker v-model="form.installed_on" /></UFormField>
          <UFormField label="Dipasang oleh" required>
            <LarkUserSelect v-model="form.installed_by" placeholder="Pilih user dari Lark" />
          </UFormField>
          <UFormField label="Catatan"><UInput v-model="form.notes" class="w-full" /></UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
