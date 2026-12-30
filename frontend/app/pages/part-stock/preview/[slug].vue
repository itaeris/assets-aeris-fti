<script setup lang="ts">
import type { Part } from '~/types/operations'
import { formatDate, partStockPath, serialFromPartSlug } from '~/utils/format'
import { companyBrand } from '~/utils/companyBrand'
import { labelQrPayload, printNiimbotLabel, qrPng } from '~/utils/niimbotLabel'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const qrSrc = ref('')
const printing = ref(false)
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
  if (!qrSrc.value || !labelCode.value || !part.value || printing.value) return
  printing.value = true
  try {
    await printNiimbotLabel({ qr: qrSrc.value, code: labelCode.value, company: part.value.company })
    try {
      await apiFetch(`${config.public.apiBase}/parts/${part.value.id}/print-logs`, { method: 'POST' })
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
      <div class="flex flex-wrap gap-2">
        <UButton to="/part-stock" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="partStockPath(part, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField label="Kode" :value="part.code" mono />
        <CopyField label="Serial" :value="part.serial" mono />
        <CopyField label="Barcode" :value="labelCode" mono />
        <CopyField label="Brand" :value="companyBrand(part.company).label" />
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
            <p class="mt-1 text-sm text-muted">Cetak langsung ke NIIMBOT B1. Nyalakan printer, tutup aplikasi NIIMBOT, lalu pilih B1 saat diminta.</p>
          </div>
          <UButton class="shrink-0" icon="i-lucide-printer" label="Cetak label" :loading="printing" @click="printLabel" />
        </div>

        <div class="mt-4 flex justify-center overflow-hidden rounded-2xl bg-muted p-4">
          <div class="origin-center scale-100 sm:scale-[1.5]">
            <NiimbotLabel :qr="qrSrc" :code="labelCode" :company="part.company" />
          </div>
        </div>

        <PrintLogList :logs="part.print_logs" />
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

  </div>
</template>
