<script setup lang="ts">
import QRCode from 'qrcode'
import type { Asset } from '~/types/inventory'
import { barcodeSvg } from '~/utils/barcode'
import { assetSpecs, barcodeFromStockSlug, formatDate, formatPrice, hardwareAssetPath, rupiah, statusColor, stockLaptopPath } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const qrSvg = ref('')

const { data: asset, status, error } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/hardware-assets/${encodeURIComponent(barcodeFromStockSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const labelCode = computed(() => asset.value?.barcode || asset.value?.code || '')
const assignee = computed(() => asset.value?.assigned_to || 'Belum di-assign')

watch(asset, async (value) => {
  if (!value) {
    qrSvg.value = ''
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

  const payload = `${window.location.origin}${prettyPath}`
  qrSvg.value = await QRCode.toString(payload, {
    type: 'svg',
    margin: 1,
    color: { dark: '#171717', light: '#ffffff' }
  })
}, { immediate: true })

function printLabel() {
  window.print()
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
        <p class="text-xs text-dimmed">Beranda / Hardware Asset / Preview</p>
        <div class="flex flex-wrap items-center gap-2">
          <CopyHeading :value="asset.name" />
          <UBadge v-if="asset.placement === 'repair' || asset.status === 'Perbaikan'" :color="statusColor.Perbaikan" variant="subtle">Perbaikan</UBadge>
        </div>
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <div class="flex gap-2">
        <UButton to="/hardware-asset" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="hardwareAssetPath(asset, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField label="Kode" :value="asset.code" mono />
        <CopyField label="Serial Number" :value="asset.serial" mono />
        <CopyField label="Merek" :value="asset.brand" />
        <CopyField label="Barcode" :value="labelCode" mono />
        <CopyField label="Prosesor" :value="asset.processor" />
        <CopyField label="Tipe Prosesor" :value="asset.processor_type" />
        <CopyField label="GPU" :value="asset.gpu" />
        <CopyField label="Tipe GPU" :value="asset.gpu_type" />
        <CopyField label="RAM" :value="asset.ram" />
        <CopyField label="Storage" :value="asset.storage" />
        <CopyField label="Spesifikasi" :value="assetSpecs(asset)" />
        <CopyField label="Kondisi" :value="asset.condition" />
        <CopyField label="Lokasi" :value="asset.location" />
        <CopyField label="Tanggal Beli" :value="formatDate(asset.purchase_date)" />
        <CopyField label="Harga Beli" :value="formatPrice(asset.price)" />
        <CopyField label="Divisi" :value="asset.department" />
        <CopyField label="Pengguna" :value="asset.assigned_to || 'Belum di-assign'" />
      </dl>
    </UCard>

    <ImageGallery :images="asset.images" kind="assets" :owner-id="asset.id" />

    <AssignedParts :parts="asset.assigned_parts" :assignee="asset.assigned_to" />

    <div class="grid gap-4 lg:grid-cols-2 lg:items-stretch">
      <UCard class="h-full">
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
            <p class="mt-1 text-sm text-muted">Ukuran label Niimbot B1 Pro: 50 × 30 mm. Scan QR untuk membuka {{ labelCode }}.</p>
          </div>
          <UButton class="shrink-0" icon="i-lucide-printer" label="Cetak label" @click="printLabel" />
        </div>

        <div class="mt-4 flex justify-center overflow-hidden rounded-2xl bg-muted p-4">
          <div class="h-[45mm] w-[75mm]">
            <div id="niimbot-label" class="niimbot-label origin-top-left scale-[1.5]">
              <div class="niimbot-top">
                <div class="niimbot-qr" v-html="qrSvg" />
                <div class="niimbot-brand">
                  <p>ASSET OF</p>
                  <img src="/logo-brand/logo-aeris.png" alt="Aeris">
                </div>
              </div>
              <div class="niimbot-barcode" v-html="barcodeSvg(labelCode)" />
              <p class="niimbot-code">{{ labelCode }}</p>
            </div>
          </div>
        </div>
      </UCard>
    </div>

    <div id="niimbot-label-print" class="niimbot-label niimbot-print-only">
      <div class="niimbot-top">
        <div class="niimbot-qr" v-html="qrSvg" />
        <div class="niimbot-brand">
          <p>ASSET OF</p>
          <img src="/logo-brand/logo-aeris.png" alt="Aeris">
        </div>
      </div>
      <div class="niimbot-barcode" v-html="barcodeSvg(labelCode)" />
      <p class="niimbot-code">{{ labelCode }}</p>
    </div>
  </div>
</template>

<style>
.niimbot-label {
  box-sizing: border-box;
  display: flex;
  width: 50mm;
  height: 30mm;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
  border: 0.2mm solid #e7e5e4;
  background: #fff;
  padding: 1.4mm 1.6mm 1.2mm;
  color: #171717;
}

.niimbot-top {
  display: flex;
  align-items: center;
  gap: 1.5mm;
  min-height: 0;
}

.niimbot-qr {
  width: 15mm;
  height: 15mm;
  flex: none;
}

.niimbot-qr svg {
  display: block;
  width: 15mm;
  height: 15mm;
}

.niimbot-brand {
  min-width: 0;
  flex: 1;
  text-align: center;
}

.niimbot-brand p {
  margin: 0;
  font-size: 2.1mm;
  font-weight: 800;
  letter-spacing: 0.12em;
  color: #1e3a5f;
}

.niimbot-brand img {
  display: block;
  width: 22mm;
  height: 8mm;
  margin: 0.6mm auto 0;
  object-fit: contain;
}

.niimbot-barcode {
  height: 5.2mm;
}

.niimbot-barcode svg {
  display: block;
  width: 100%;
  height: 5.2mm;
}

.niimbot-code {
  margin: 0.4mm 0 0;
  text-align: center;
  font-family: ui-monospace, monospace;
  font-size: 1.9mm;
  font-weight: 800;
  letter-spacing: 0.02em;
}

.niimbot-print-only {
  display: none;
}

@media print {
  @page {
    size: 50mm 30mm;
    margin: 0;
  }

  body * {
    visibility: hidden;
  }

  #niimbot-label-print,
  #niimbot-label-print * {
    visibility: visible;
  }

  #niimbot-label-print {
    position: fixed;
    inset: 0;
    display: flex;
    border: 0;
  }
}
</style>
