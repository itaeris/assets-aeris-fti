<script setup lang="ts">
import QRCode from 'qrcode'
import type { Part } from '~/types/operations'
import { barcodeSvg } from '~/utils/barcode'
import { formatDate, partStockPath, serialFromPartSlug } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const qrSvg = ref('')
const assignOpen = ref(false)
const assigning = ref(false)
const assignError = ref('')
const assignForm = reactive({
  assigned_to: '',
  location: 'Headquarter'
})

const { data: part, status, error, refresh } = useApiFetch<Part>(
  () => `${config.public.apiBase}/parts/${encodeURIComponent(serialFromPartSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const labelCode = computed(() => part.value?.barcode || part.value?.serial || part.value?.code || '')
const assignee = computed(() => part.value?.assigned_to || 'Belum di-assign')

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

function startAssign() {
  if (!part.value) return
  assignForm.assigned_to = part.value.assigned_to ?? ''
  assignForm.location = part.value.location || 'Headquarter'
  assignError.value = ''
  assignOpen.value = true
}

async function assign() {
  if (!part.value) return
  if (!assignForm.assigned_to) {
    assignError.value = 'Pilih user yang akan memakai part ini.'
    return
  }

  assigning.value = true
  assignError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/parts/${part.value.id}`, {
      method: 'PUT',
      body: {
        name: part.value.name,
        serial: part.value.serial,
        category: part.value.category,
        spec: part.value.spec || null,
        quantity: part.value.quantity,
        location: assignForm.location,
        assigned_to: assignForm.assigned_to,
        purchase_date: part.value.purchase_date,
        notes: part.value.notes || null
      }
    })
    bump()
    toast.add({ title: `Part di-assign ke ${assignForm.assigned_to}`, color: 'success' })
    assignOpen.value = false
    await refresh()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    assignError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal assign part' : (data?.message || 'Gagal assign part')
  } finally {
    assigning.value = false
  }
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

  <UAlert v-else-if="error || !part" color="error" title="Part tidak ditemukan" description="Part ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Part Stock / Preview</p>
        <CopyHeading :value="part.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ part.code }} · {{ part.serial }}</p>
      </div>
      <div class="flex gap-2">
        <UButton to="/part-stock" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="partStockPath(part, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField label="Kode" :value="part.code" mono />
        <CopyField label="Serial" :value="part.serial" mono />
        <CopyField label="Barcode" :value="labelCode" mono />
        <CopyField label="Kategori" :value="part.category" />
        <CopyField label="Spesifikasi" :value="part.spec" />
        <CopyField label="Qty" :value="part.quantity" />
        <CopyField label="Lokasi" :value="part.location" />
        <CopyField label="Pengguna" :value="part.assigned_to || 'Belum di-assign'" />
        <CopyField label="Tanggal beli" :value="formatDate(part.purchase_date)" />
        <CopyField label="Catatan" :value="part.notes" wide />
      </dl>
    </UCard>

    <ImageGallery :images="part.images" kind="parts" :owner-id="part.id" />

    <div class="grid gap-4 lg:grid-cols-2 lg:items-stretch">
      <UCard class="h-full">
        <p class="text-xs text-dimmed">Assignment</p>
        <p class="mt-1 text-xl font-bold tracking-tight">{{ assignee }}</p>
        <p class="mt-1 text-sm text-muted">
          {{ part.assigned_to ? `Part ini dipakai oleh ${part.assigned_to}.` : 'Part ini masih di stok dan belum diberikan ke user.' }}
        </p>
        <p class="mt-2 text-sm text-muted">{{ part.quantity }} tersedia{{ part.location ? ` · ${part.location}` : '' }}</p>
        <UButton
          class="mt-4"
          icon="i-lucide-user-check"
          :label="part.assigned_to ? 'Ganti user' : 'Assign ke user'"
          @click="startAssign"
        />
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

    <UModal v-model:open="assignOpen" title="Assign part ke user">
      <template #body>
        <form class="grid gap-4" @submit.prevent="assign">
          <UFormField label="Pengguna" required>
            <LarkUserSelect v-model="assignForm.assigned_to" placeholder="Pilih user dari Lark" />
          </UFormField>
          <UFormField label="Lokasi">
            <USelect v-model="assignForm.location" :items="locationItems(assignForm.location)" class="w-full" />
          </UFormField>
          <p v-if="assignError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error">{{ assignError }}</p>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="assignOpen = false" />
            <UButton type="submit" :loading="assigning" label="Assign" />
          </div>
        </form>
      </template>
    </UModal>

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
