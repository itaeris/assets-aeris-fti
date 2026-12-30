<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import { assetSpecs, barcodeFromStockSlug, formatDate, formatPrice, hardwareAssetPath, rupiah, statusColor, stockLaptopPath } from '~/utils/format'
import { inventoryGroupForCategory, inventoryListPath, isComputerCategory, needsAssignment } from '~/utils/inventory'
import { labelQrPayload, printNiimbotLabel, qrPng } from '~/utils/niimbotLabel'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const qrSrc = ref('')
const printing = ref(false)

const { data: asset, status, error, refresh } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/hardware-assets/${encodeURIComponent(barcodeFromStockSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const labelCode = computed(() => asset.value?.barcode || asset.value?.code || '')
const assignee = computed(() => asset.value?.assigned_to || 'Belum di-assign')

watch(asset, async (value) => {
  if (!value) {
    qrSrc.value = ''
    return
  }

  if (value.placement === 'stock') {
    await navigateTo(stockLaptopPath(value, 'preview'), { replace: true })
    return
  }

  const prettyPath = hardwareAssetPath(value, 'preview')
  if (decodeURIComponent(route.path) !== decodeURIComponent(prettyPath)) {
    await navigateTo(prettyPath, { replace: true })
    return
  }

  qrSrc.value = await qrPng(labelQrPayload(labelCode.value))
}, { immediate: true })

function printErrorMessage(error: unknown) {
  const message = error instanceof Error ? error.message : ''
  if (message.includes('user gesture') || message.includes('NotFoundError') || message.includes('cancelled')) {
    return 'Pilih NIIMBOT B1 untuk mencetak.'
  }
  return message || 'Gagal mencetak label'
}

async function printLabel() {
  if (!qrSrc.value || !labelCode.value || !asset.value || printing.value) return
  printing.value = true
  try {
    await printNiimbotLabel({ qr: qrSrc.value, code: labelCode.value, company: asset.value.company })
    try {
      await apiFetch(`${config.public.apiBase}/assets/${asset.value.id}/print-logs`, { method: 'POST' })
      await refresh()
    } catch {
      toast.add({ title: 'Label tercetak, tetapi log gagal disimpan', color: 'warning' })
    }
    toast.add({ title: 'Label terkirim ke printer', color: 'success' })
  } catch (error) {
    toast.add({ title: printErrorMessage(error), color: 'error' })
  } finally {
    printing.value = false
  }
}

useSeoMeta({ title: () => asset.value ? `Preview ${asset.value.name} · Space Asset` : 'Preview hardware · Space Asset' })
</script>

<template>
  <div v-if="!asset && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-48" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 8" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !asset" color="error" title="Hardware tidak ditemukan" description="Data perangkat ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / {{ inventoryGroupForCategory(asset.category).label }} / Preview</p>
        <div class="flex flex-wrap items-center gap-2">
          <CopyHeading :value="asset.name" />
          <UBadge v-if="asset.placement === 'repair' || asset.status === 'Perbaikan'" :color="statusColor.Perbaikan" variant="subtle">Perbaikan</UBadge>
        </div>
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UButton :to="inventoryListPath(asset)" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="hardwareAssetPath(asset, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField label="Kode" :value="asset.code" mono />
        <CopyField label="Serial Number" :value="asset.serial" mono />
        <CopyField label="Merek" :value="asset.brand" />
        <CopyField label="Brand" :value="asset.company_name || 'Aeris'" />
        <CopyField label="Barcode" :value="labelCode" mono />
        <template v-if="isComputerCategory(asset.category)">
          <CopyField label="Prosesor" :value="asset.processor" />
          <CopyField label="Tipe Prosesor" :value="asset.processor_type" />
          <CopyField label="GPU" :value="asset.gpu" />
          <CopyField label="Tipe GPU" :value="asset.gpu_type" />
          <CopyField label="RAM" :value="asset.ram" />
          <CopyField label="Storage" :value="asset.storage" />
          <CopyField label="Spesifikasi" :value="assetSpecs(asset)" />
        </template>
        <CopyField label="Kondisi" :value="asset.condition" />
        <CopyField label="Lokasi" :value="asset.location" />
        <CopyField label="Tanggal Beli" :value="formatDate(asset.purchase_date)" />
        <CopyField label="Harga Beli" :value="formatPrice(asset.price)" />
        <CopyField label="Divisi" :value="asset.department" />
        <CopyField v-if="needsAssignment(asset.category)" label="Pengguna" :value="asset.assigned_to || 'Belum di-assign'" />
      </dl>
    </UCard>

    <ImageGallery :images="asset.images" kind="assets" :owner-id="asset.id" />

    <AssignedParts v-if="needsAssignment(asset.category)" :parts="asset.assigned_parts" :assignee="asset.assigned_to" />

    <div class="grid gap-4 lg:grid-cols-2 lg:items-stretch">
      <UCard v-if="needsAssignment(asset.category)" class="h-full">
        <p class="text-xs text-dimmed">Assignment</p>
        <p class="mt-1 text-xl font-bold tracking-tight">{{ assignee }}</p>
        <p class="mt-1 text-sm text-muted">
          {{ asset.assigned_to ? `Perangkat ini dipakai oleh ${asset.assigned_to} · ${asset.department}` : 'Perangkat ini belum diberikan ke user.' }}
        </p>
        <AssignmentTree :holders="asset.holders" />
      </UCard>

      <UCard class="print:hidden">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <h2 class="text-base font-semibold">Asset QR Code</h2>
            <p class="mt-1 text-sm text-muted">Cetak langsung ke NIIMBOT B1. Nyalakan printer, tutup aplikasi NIIMBOT, lalu pilih B1 saat diminta.</p>
          </div>
          <UButton class="shrink-0" icon="i-lucide-printer" label="Cetak label" :loading="printing" @click="printLabel" />
        </div>

        <div class="mt-4 flex justify-center overflow-hidden rounded-2xl bg-muted p-4">
          <div class="origin-center scale-100 sm:scale-[1.5]">
            <NiimbotLabel :qr="qrSrc" :code="labelCode" :company="asset.company" />
          </div>
        </div>

        <PrintLogList :logs="asset.print_logs" />
      </UCard>
    </div>
  </div>
</template>
