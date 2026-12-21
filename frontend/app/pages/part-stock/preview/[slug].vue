<script setup lang="ts">
import QRCode from 'qrcode'
import type { Part } from '~/types/operations'
import { barcodeSvg } from '~/utils/barcode'
import { formatDate, partStockPath, serialFromPartSlug } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const qrSvg = ref('')

const { data: part, status, error } = useApiFetch<Part>(
  () => `${config.public.apiBase}/parts/${encodeURIComponent(serialFromPartSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const labelCode = computed(() => part.value?.barcode || part.value?.serial || part.value?.code || '')

watch(part, async (value) => {
  if (!value) {
    qrSvg.value = ''
    return
  }
  const payload = `${window.location.origin}${partStockPath(value, 'preview')}`
  qrSvg.value = await QRCode.toString(payload, {
    type: 'svg',
    margin: 1,
    color: { dark: '#171717', light: '#ffffff' }
  })
}, { immediate: true })

function printLabel() {
  window.print()
}

useSeoMeta({ title: () => part.value ? `Preview ${part.value.name} · Space Asset` : 'Preview part · Space Asset' })
</script>

<template>
  <div v-if="!part && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-48" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 8" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !part" color="error" title="Part tidak ditemukan" description="Suku cadang ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Part Stock / Preview</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ part.name }}</h1>
        <p class="mt-1 font-mono text-sm text-dimmed">{{ part.code }} · {{ part.serial }}</p>
      </div>
      <div class="flex gap-2">
        <UButton to="/part-stock" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="partStockPath(part, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <div><dt class="text-xs text-dimmed">Kode</dt><dd class="font-mono font-medium">{{ part.code }}</dd></div>
        <div><dt class="text-xs text-dimmed">Serial</dt><dd class="font-mono font-medium">{{ part.serial || '-' }}</dd></div>
        <div><dt class="text-xs text-dimmed">Barcode</dt><dd class="font-mono font-medium">{{ labelCode }}</dd></div>
        <div><dt class="text-xs text-dimmed">Kategori</dt><dd class="font-medium">{{ part.category }}</dd></div>
        <div><dt class="text-xs text-dimmed">Spesifikasi</dt><dd class="font-medium">{{ part.spec || '-' }}</dd></div>
        <div><dt class="text-xs text-dimmed">Qty</dt><dd class="font-medium">{{ part.quantity }}</dd></div>
        <div><dt class="text-xs text-dimmed">Lokasi</dt><dd class="font-medium">{{ part.location || '-' }}</dd></div>
        <div><dt class="text-xs text-dimmed">Tanggal beli</dt><dd class="font-medium">{{ formatDate(part.purchase_date) }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-xs text-dimmed">Catatan</dt><dd class="font-medium">{{ part.notes || '-' }}</dd></div>
      </dl>
    </UCard>

    <div class="grid gap-4 lg:grid-cols-2 lg:items-stretch">
      <UCard class="h-full">
        <p class="text-xs text-dimmed">Stok</p>
        <p class="mt-1 text-xl font-bold tracking-tight">{{ part.quantity }} tersedia</p>
        <p class="mt-1 text-sm text-muted">
          {{ part.location ? `Suku cadang ini disimpan di ${part.location}.` : 'Lokasi penyimpanan belum diisi.' }}
        </p>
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
