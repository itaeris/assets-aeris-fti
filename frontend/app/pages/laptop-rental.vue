<script setup lang="ts">
import type { Rental } from '~/types/operations'
import { formatDate } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { current } = useAppSettings()
const open = ref(false)
const returning = ref<Rental | null>(null)
const form = reactive({
  asset_id: undefined as number | undefined,
  borrower: '',
  department: 'IT',
  rented_on: new Date().toISOString().slice(0, 10),
  due_on: new Date().toISOString().slice(0, 10),
  notes: ''
})
const draft = useFormDraft('rental-create-draft', form, () => open.value)
const returnForm = reactive({
  returned_on: new Date().toISOString().slice(0, 10),
  condition_in: 'Baik',
  notes: ''
})

const { data, status } = useApiFetch<{
  data: Rental[]
  available: { id: number, code: string, name: string, condition: string }[]
}>(`${apiBase}/rentals`, { lazy: true, server: false, watch: [version] })

const availableItems = computed(() => (data.value?.available ?? []).map(asset => ({ label: `${asset.name} · ${asset.code}`, value: asset.id })))

async function save() {
  if (!availableItems.value.length) {
    toast.add({ title: 'Belum ada stok laptop.', color: 'error' })
    return
  }
  await send('/rentals', { method: 'POST', body: form })
  toast.add({ title: 'Laptop dipinjamkan dan keluar dari stok', color: 'success' })
  open.value = false
  draft.clear()
}

async function giveBack() {
  if (!returning.value) return
  await send(`/rentals/${returning.value.id}/return`, { method: 'POST', body: returnForm })
  toast.add({ title: 'Laptop kembali ke Stock Laptop', color: 'success' })
  returning.value = null
}

async function remove(row: Rental) {
  const ok = await confirmDelete({
    title: 'Hapus peminjaman?',
    description: `${row.borrower} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(`/rentals/${row.id}`, { method: 'DELETE' })
}

useSeoMeta({ title: 'Laptop Rental · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Laptop Rental</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Laptop Rental</h1>
        <p class="mt-1 text-sm text-muted">Peminjaman sementara dari Stock Laptop. Bisa dikelola tim GA maupun IT.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons menu="laptop-rental" />
        <UButton icon="i-lucide-plus" label="Pinjamkan laptop" @click="() => { if (!draft.restore()) form.department = current().default_department; open = true }" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Laptop</th>
              <th class="px-4 py-3.5 font-semibold">Peminjam</th>
              <th class="px-4 py-3.5 font-semibold">Dipinjam</th>
              <th class="px-4 py-3.5 font-semibold">Jatuh tempo</th>
              <th class="px-4 py-3.5 font-semibold">Status</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Belum ada peminjaman.</td>
            </tr>
            <tr v-for="row in data?.data" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">
                <div class="font-medium">{{ row.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ row.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ row.borrower }} · {{ row.department }}</td>
              <td class="px-4 py-3">{{ formatDate(row.rented_on) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.due_on) }}</td>
              <td class="px-4 py-3">{{ row.status === 'returned' ? 'Dikembalikan' : 'Dipinjam' }}</td>
              <td class="px-4 py-3 text-right">
                <UButton v-if="row.status === 'active'" size="xs" label="Kembalikan" @click="returning = row" />
                <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" @click="remove(row)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal v-model:open="open" title="Pinjamkan laptop dari stok" :dismissible="false">
      <template #body>
        <form class="grid gap-4" @submit.prevent="save">
          <UFormField label="Laptop tersedia" required>
            <USelect
              v-model="form.asset_id"
              :items="availableItems"
              :placeholder="availableItems.length ? 'Pilih laptop' : 'Belum ada stok'"
              :disabled="!availableItems.length"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Peminjam" required><LarkUserSelect v-model="form.borrower" placeholder="Pilih peminjam dari Lark" /></UFormField>
          <UFormField label="Divisi"><CreatableSelect v-model="form.department" :options="departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable /></UFormField>
          <UFormField label="Tanggal pinjam"><AppDatePicker v-model="form.rented_on" /></UFormField>
          <UFormField label="Jatuh tempo"><AppDatePicker v-model="form.due_on" /></UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" label="Pinjamkan" />
          </div>
        </form>
      </template>
    </UModal>

    <UModal :open="!!returning" title="Kembalikan laptop" @update:open="value => { if (!value) returning = null }">
      <template #body>
        <form class="grid gap-4" @submit.prevent="giveBack">
          <UFormField label="Tanggal kembali"><AppDatePicker v-model="returnForm.returned_on" /></UFormField>
          <UFormField label="Kondisi terbaru"><USelect v-model="returnForm.condition_in" :items="conditions" class="w-full" /></UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="returning = null" />
            <UButton type="submit" label="Kembalikan ke stok" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
