<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import { assetSpecs, barcodeFromStockSlug, formatDate, formatPrice, hardwareAssetPath, rupiah, stockLaptopPath } from '~/utils/format'
import { inventoryGroupForCategory, inventoryListPath, isComputerCategory, needsAssignment } from '~/utils/inventory'
import { labelQrPayload, printNiimbotLabel, qrPng } from '~/utils/niimbotLabel'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const { data: meta } = useMetaData()
const qrSrc = ref('')
const printing = ref(false)
const assignOpen = ref(false)
const assigning = ref(false)
const assignError = ref('')
const assignForm = reactive({
  assigned_to: '',
  department: 'IT',
  location: 'Headquarter'
})

const { data: asset, status, error, refresh } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/stock-laptops/${encodeURIComponent(barcodeFromStockSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const labelCode = computed(() => asset.value?.barcode || asset.value?.code || '')
const assignee = computed(() => asset.value?.assigned_to || 'Belum di-assign')

watch(asset, async (value) => {
  if (!value) {
    qrSrc.value = ''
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

function startAssign() {
  if (!asset.value) return
  assignForm.assigned_to = ''
  assignForm.department = asset.value.department || 'IT'
  assignForm.location = asset.value.location || 'Headquarter'
  assignError.value = ''
  assignOpen.value = true
}

async function assign() {
  if (!asset.value) return
  if (!assignForm.assigned_to) {
    assignError.value = 'Pilih user yang akan memakai laptop ini.'
    return
  }

  assigning.value = true
  assignError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/assets/${asset.value.id}`, {
      method: 'PUT',
      body: {
        name: asset.value.name,
        category: asset.value.category,
        brand: asset.value.brand,
        specs: asset.value.specs || null,
        processor: asset.value.processor || null,
        processor_type: asset.value.processor_type || null,
        ram: asset.value.ram || null,
        storage: asset.value.storage || null,
        gpu: asset.value.gpu || null,
        gpu_type: asset.value.gpu_type || null,
        barcode: asset.value.barcode || null,
        serial: asset.value.serial,
        price: asset.value.price,
        status: 'Dipakai',
        condition: asset.value.condition,
        department: assignForm.department,
        assigned_to: assignForm.assigned_to,
        location: assignForm.location,
        purchase_date: asset.value.purchase_date,
        warranty_end: asset.value.warranty_end || null
      }
    })
    bump()
    toast.add({ title: `Laptop di-assign ke ${assignForm.assigned_to}`, color: 'success' })
    assignOpen.value = false
    await navigateTo(hardwareAssetPath(asset.value, 'preview'))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    assignError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal assign laptop' : (data?.message || 'Gagal assign laptop')
  } finally {
    assigning.value = false
  }
}

useSeoMeta({ title: () => asset.value ? `Preview ${asset.value.name} · Space Asset` : 'Preview laptop · Space Asset' })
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

  <UAlert v-else-if="error || !asset" color="error" title="Laptop tidak ditemukan" description="Data stok ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / {{ inventoryGroupForCategory(asset.category).label }} / Preview</p>
        <CopyHeading :value="asset.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UButton :to="inventoryListPath(asset)" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="stockLaptopPath(asset, 'manage')" icon="i-lucide-pencil" label="Edit" />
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
      </dl>
    </UCard>

    <ImageGallery :images="asset.images" kind="assets" :owner-id="asset.id" />

    <div class="grid gap-4 lg:grid-cols-2 lg:items-stretch">
      <UCard v-if="needsAssignment(asset.category)" class="h-full">
        <p class="text-xs text-dimmed">Assignment</p>
        <p class="mt-1 text-xl font-bold tracking-tight">{{ assignee }}</p>
        <p class="mt-1 text-sm text-muted">
          {{ asset.assigned_to ? `Perangkat ini dipakai oleh ${asset.assigned_to} · ${asset.department}` : 'Perangkat ini masih di stok dan belum diberikan ke user.' }}
        </p>
        <AssignmentTree :holders="asset.holders" />
        <UButton
          v-if="!asset.assigned_to"
          class="mt-4"
          icon="i-lucide-user-check"
          label="Assign ke user"
          @click="startAssign"
        />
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

    <UModal v-model:open="assignOpen" title="Assign laptop ke user">
      <template #body>
        <form class="grid gap-4" @submit.prevent="assign">
          <UFormField label="Pengguna" required>
            <LarkUserSelect v-model="assignForm.assigned_to" placeholder="Pilih user dari Lark" />
          </UFormField>
          <UFormField label="Divisi">
            <CreatableSelect v-model="assignForm.department" :options="meta?.departments ?? departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable />
          </UFormField>
          <UFormField label="Lokasi">
            <CreatableSelect v-model="assignForm.location" :options="locationItems(assignForm.location)" storage-key="asset-locations" placeholder="Pilih atau tambah lokasi" :clearable="false" />
          </UFormField>
          <p v-if="assignError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error">{{ assignError }}</p>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="assignOpen = false" />
            <UButton type="submit" :loading="assigning" label="Assign" />
          </div>
        </form>
      </template>
    </UModal>

  </div>
</template>
