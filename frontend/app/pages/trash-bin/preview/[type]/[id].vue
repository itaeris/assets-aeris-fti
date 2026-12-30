<script setup lang="ts">
import type { TrashDetail } from '~/types/operations'
import { formatDate, formatMoney, rupiah } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { send } = useOperations()
const restoring = ref(false)

const type = computed(() => String(route.params.type))
const id = computed(() => String(route.params.id))

const { data: item, status, error } = useApiFetch<TrashDetail>(
  () => `${config.public.apiBase}/trash/${encodeURIComponent(type.value)}/${encodeURIComponent(id.value)}`,
  { lazy: true, server: false, watch: [type, id] }
)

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

const dateLabels = new Set(['Tanggal beli', 'Garansi', 'Tanggal pasang', 'Mulai', 'Tanggal mulai', 'Perkiraan selesai', 'Tanggal selesai', 'Tanggal terima', 'Tanggal pinjam', 'Jatuh tempo', 'Tanggal kembali'])
const moneyLabels = new Set(['Harga beli', 'Biaya'])

function displayValue(field: TrashDetail['fields'][number]) {
  if (field.value === null || field.value === undefined || field.value === '') return '-'
  if (dateLabels.has(field.label)) return formatDate(String(field.value))
  if (moneyLabels.has(field.label)) {
    const currency = item.value?.fields.find(entry => entry.label === 'Mata uang')?.value
    return field.label === 'Biaya' && item.value?.type === 'subscription'
      ? formatMoney(Number(field.value), String(currency || 'IDR'))
      : rupiah.format(Number(field.value))
  }
  return String(field.value)
}

async function restore() {
  if (!item.value) return
  restoring.value = true
  try {
    await send('/trash/restore', { method: 'POST', body: { type: item.value.type, id: item.value.id } })
    toast.add({ title: 'Data dikembalikan', color: 'success' })
    await navigateTo('/trash-bin')
  } finally {
    restoring.value = false
  }
}

useSeoMeta({ title: () => item.value ? `Preview ${item.value.label} · Space Asset` : 'Preview Trash Bin · Space Asset' })
</script>

<template>
  <div v-if="!item && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-40" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 6" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !item" color="error" title="Data tidak ditemukan" description="Item ini tidak ada di Trash Bin atau sudah melewati batas restore." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Trash Bin / Preview</p>
        <CopyHeading :value="item.label" />
        <p class="mt-1 text-sm text-dimmed">{{ labels[item.type] || item.type }} · dihapus {{ formatDate(item.deleted_at.slice(0, 10)) }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UButton to="/trash-bin" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton icon="i-lucide-rotate-ccw" label="Restore" :loading="restoring" @click="restore" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField
          v-for="field in item.fields"
          :key="field.label"
          :label="field.label"
          :value="displayValue(field)"
          :mono="field.mono"
          :wide="field.label.startsWith('Catatan') || field.label === 'Alasan pakai service' || field.label === 'Link web'"
        />
        <CopyField label="Batas restore" :value="formatDate(item.expires_at)" />
      </dl>
    </UCard>

    <ImageGallery
      v-if="item.image_owner_id"
      :images="item.images"
      :kind="item.image_kind"
      :owner-id="item.image_owner_id"
      readonly
    />
  </div>
</template>
