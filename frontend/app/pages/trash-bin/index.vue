<script setup lang="ts">
import type { TrashItem } from '~/types/operations'
import { formatDate } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const emptying = ref(false)
const acting = ref(false)
const selected = ref<string[]>([])
const { data, status } = useApiFetch<{ data: TrashItem[] }>(`${apiBase}/trash`, {
  lazy: true,
  server: false,
  watch: [version]
})

const labels: Record<string, string> = {
  hardware: 'Hardware Asset',
  stock: 'Stock Laptop',
  part: 'Part Stock',
  part_history: 'Riwayat pemasangan part',
  subscription: 'Langganan software',
  repair: 'Arsip perbaikan',
  handover: 'Serah terima perangkat',
  rental: 'Peminjaman laptop'
}

const items = computed(() => data.value?.data ?? [])
const selectedItems = computed(() => items.value.filter(item => selected.value.includes(itemKey(item))))
const allSelected = computed(() => items.value.length > 0 && selectedItems.value.length === items.value.length)
const someSelected = computed(() => selectedItems.value.length > 0 && !allSelected.value)

watch(items, (rows) => {
  const keys = new Set(rows.map(itemKey))
  selected.value = selected.value.filter(key => keys.has(key))
})

function itemKey(item: TrashItem) {
  return `${item.type}-${item.id}`
}

function previewPath(item: TrashItem) {
  return `/trash-bin/preview/${item.type}/${item.id}`
}

function toggleAll(value: boolean | 'indeterminate') {
  selected.value = value === true ? items.value.map(itemKey) : []
}

function toggleItem(item: TrashItem, value: boolean | 'indeterminate') {
  const key = itemKey(item)
  selected.value = value === true
    ? [...new Set([...selected.value, key])]
    : selected.value.filter(itemKeyValue => itemKeyValue !== key)
}

function selectedPayload() {
  return selectedItems.value.map(item => ({ type: item.type, id: item.id }))
}

async function restore(item: TrashItem) {
  await send('/trash/restore', { method: 'POST', body: { type: item.type, id: item.id } })
  toast.add({ title: 'Data dikembalikan', color: 'success' })
}

async function restoreSelected() {
  if (!selectedItems.value.length) return
  acting.value = true
  try {
    await send('/trash/restore-many', { method: 'POST', body: { items: selectedPayload() } })
    selected.value = []
    toast.add({ title: 'Data terpilih dikembalikan', color: 'success' })
  } finally {
    acting.value = false
  }
}

async function deleteSelected() {
  if (!selectedItems.value.length) return
  const ok = await confirmDelete({
    title: 'Hapus data terpilih?',
    description: `${selectedItems.value.length} data akan dihapus permanen dan tidak bisa dikembalikan.`,
    confirmLabel: 'Hapus permanen'
  })
  if (!ok) return
  acting.value = true
  try {
    await send('/trash/force-delete', { method: 'POST', body: { items: selectedPayload() } })
    selected.value = []
    toast.add({ title: 'Data terpilih dihapus permanen', color: 'success' })
  } finally {
    acting.value = false
  }
}

async function emptyTrash() {
  if (!items.value.length) return
  const ok = await confirmDelete({
    title: 'Kosongkan Trash Bin?',
    description: 'Semua data di Trash Bin akan dihapus permanen dan tidak bisa dikembalikan.',
    confirmLabel: 'Empty Trash'
  })
  if (!ok) return
  emptying.value = true
  try {
    await send('/trash/empty', { method: 'POST' })
    selected.value = []
    toast.add({ title: 'Trash Bin dikosongkan', color: 'success' })
  } finally {
    emptying.value = false
  }
}

useSeoMeta({ title: 'Trash Bin · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Trash Bin</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Trash Bin</h1>
        <p class="mt-1 text-sm text-muted">Data yang dihapus masih bisa dikembalikan selama 30 hari. Setelah itu terhapus permanen.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons menu="trash-bin" />
        <UButton
          color="error"
          variant="outline"
          icon="i-lucide-trash-2"
          label="Empty Trash"
          :disabled="!items.length"
          :loading="emptying"
          @click="emptyTrash"
        />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div v-if="selectedItems.length" class="flex flex-col gap-3 border-b border-default px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">{{ selectedItems.length }} data dipilih</p>
        <div class="flex flex-wrap gap-2">
          <UButton color="neutral" variant="outline" icon="i-lucide-rotate-ccw" label="Restore terpilih" :loading="acting" @click="restoreSelected" />
          <UButton color="error" variant="outline" icon="i-lucide-trash-2" label="Hapus terpilih" :loading="acting" @click="deleteSelected" />
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="w-10 px-4 py-3.5">
                <UCheckbox
                  :model-value="allSelected ? true : someSelected ? 'indeterminate' : false"
                  aria-label="Pilih semua"
                  @update:model-value="toggleAll"
                  @click.stop
                />
              </th>
              <th class="px-4 py-3.5 font-semibold">Jenis</th>
              <th class="px-4 py-3.5 font-semibold">Data</th>
              <th class="px-4 py-3.5 font-semibold">Dihapus</th>
              <th class="px-4 py-3.5 font-semibold">Batas restore</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!items.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Trash Bin kosong.</td>
            </tr>
            <tr
              v-for="item in items"
              :key="itemKey(item)"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(previewPath(item))"
            >
              <td class="px-4 py-3" @click.stop>
                <UCheckbox
                  :model-value="selected.includes(itemKey(item))"
                  :aria-label="`Pilih ${item.label}`"
                  @update:model-value="value => toggleItem(item, value)"
                />
              </td>
              <td class="px-4 py-3">{{ labels[item.type] || item.type }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <RowThumb :images="item.images" :alt="item.label" />
                  <span>{{ item.label }}</span>
                </div>
              </td>
              <td class="px-4 py-3">{{ formatDate(item.deleted_at.slice(0, 10)) }}</td>
              <td class="px-4 py-3">{{ formatDate(item.expires_at) }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex items-center justify-end gap-1">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="previewPath(item)" />
                  <UButton icon="i-lucide-rotate-ccw" color="neutral" variant="ghost" size="sm" aria-label="Restore" @click="restore(item)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
