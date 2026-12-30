<script setup lang="ts">
import type { Asset, Meta } from '~/types/inventory'
import type { MediaImage } from '~/types/media'
import type { Repair } from '~/types/operations'
import { barcodeFromStockSlug, formatDate, hardwareAssetPath, repairStatusLabel, rupiah, statusColor, stockLaptopPath } from '~/utils/format'
import { companySelectItems, companyValue } from '~/utils/companyBrand'
import { inventoryGroupForCategory, isComputerCategory, needsAssignment } from '~/utils/inventory'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const { data: meta } = useMetaData()
const { syncImages } = useMedia()
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])

const { data: asset, status, error } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/hardware-assets/${encodeURIComponent(barcodeFromStockSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const { data: repairs, refresh: refreshRepairs } = useApiFetch<{ data: Repair[] }>(
  () => `${config.public.apiBase}/repairs?scope=all&asset_id=${asset.value?.id ?? ''}`,
  { lazy: true, server: false, immediate: false }
)

watch(() => asset.value?.id, (id) => {
  if (id) refreshRepairs()
}, { immediate: true })

const saving = ref(false)
const formError = ref('')
const form = reactive({
  name: '',
  category: 'Laptop',
  brand: '',
  company: companyValue('aeris'),
  assigned_to: '',
  department: 'IT',
  location: 'Headquarter',
  condition: 'Baik',
  status: 'Dipakai',
  processor: '',
  processor_type: '',
  ram: '',
  storage: '',
  gpu: '',
  gpu_type: '',
  barcode: '',
  serial: '',
  price: '' as number | string,
  purchase_date: '',
  warranty_end: ''
})
const lists = computed(() => meta.value as Meta | null)
const showComputerSpecs = computed(() => isComputerCategory(form.category))
const showAssignment = computed(() => needsAssignment(form.category))
const draft = useFormDraft(`hardware-edit-${String(route.params.slug)}`, form)

watch(asset, async (value) => {
  if (!value) return

  if (value.placement === 'stock') {
    await navigateTo(stockLaptopPath(value, 'manage'), { replace: true })
    return
  }

  const prettyPath = hardwareAssetPath(value, 'manage')
  if (decodeURIComponent(route.path) !== decodeURIComponent(prettyPath)) {
    await navigateTo(prettyPath, { replace: true })
    return
  }

  Object.assign(form, {
    name: value.name,
    category: value.category,
    brand: value.brand,
    company: companyValue(value.company),
    assigned_to: value.assigned_to ?? '',
    department: value.department,
    location: value.location,
    condition: value.condition,
    status: value.status,
    processor: value.processor ?? '',
    processor_type: value.processor_type ?? '',
    ram: value.ram ?? '',
    storage: value.storage ?? '',
    gpu: value.gpu ?? '',
    gpu_type: value.gpu_type ?? '',
    barcode: value.barcode || value.code,
    serial: value.serial,
    price: value.price ?? '',
    purchase_date: value.purchase_date,
    warranty_end: value.warranty_end ?? ''
  })
  draft.restore()
}, { immediate: true })

async function save() {
  if (!asset.value) return
  saving.value = true
  formError.value = ''
  try {
    const saved = await apiFetch<Asset>(`${config.public.apiBase}/assets/${asset.value.id}`, {
      method: 'PUT',
      body: {
        ...form,
        price: String(form.price).replace(/\D/g, '') ? Number(String(form.price).replace(/\D/g, '')) : null,
        assigned_to: showAssignment.value ? (form.assigned_to || null) : null,
        warranty_end: form.warranty_end || null,
        processor: form.processor || null,
        processor_type: form.processor_type || null,
        ram: form.ram || null,
        storage: form.storage || null,
        gpu: form.gpu || null,
        gpu_type: form.gpu_type || null,
        barcode: form.barcode || null
      }
    })
    await syncImages('assets', asset.value.id, imageFiles.value, removedImages.value)
    bump()
    draft.clear()
    toast.add({ title: 'Hardware diperbarui', color: 'success' })
    await navigateTo(hardwareAssetPath(saved, 'preview'))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    formError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan' : 'Gagal menyimpan hardware'
  } finally {
    saving.value = false
  }
}

useSeoMeta({ title: () => asset.value ? `Edit ${asset.value.name} · Space Asset` : 'Edit hardware · Space Asset' })
</script>

<template>
  <div v-if="!asset && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-40" />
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
        <p class="text-xs text-dimmed">Beranda / {{ inventoryGroupForCategory(asset.category).label }} / Edit</p>
        <div class="flex flex-wrap items-center gap-2">
          <CopyHeading :value="asset.name" />
          <UBadge v-if="asset.placement === 'repair' || asset.status === 'Perbaikan'" :color="statusColor.Perbaikan" variant="subtle">Perbaikan</UBadge>
        </div>
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <UButton :to="hardwareAssetPath(asset, 'preview')" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
    </div>

    <UCard>
      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
        <UFormField label="Nama / Model" required class="sm:col-span-2">
          <UInput v-model="form.name" class="w-full" />
        </UFormField>
        <UFormField label="Merek" required>
          <UInput v-model="form.brand" class="w-full" />
        </UFormField>
        <UFormField label="Brand" required>
          <USelect v-model="form.company" :items="companySelectItems" class="w-full" />
        </UFormField>
        <UFormField label="Kategori">
          <USelect v-model="form.category" :items="lists?.categories ?? ['Laptop']" class="w-full" />
        </UFormField>
        <UFormField label="Serial Number" required>
          <UInput v-model="form.serial" class="w-full font-mono" />
        </UFormField>
        <UFormField label="Barcode">
          <UInput v-model="form.barcode" class="w-full font-mono" />
        </UFormField>
        <UFormField v-if="showAssignment" label="Pengguna" required>
          <LarkUserSelect v-model="form.assigned_to" placeholder="Pilih pengguna dari Lark" />
        </UFormField>
        <UFormField label="Divisi">
          <CreatableSelect v-model="form.department" :options="lists?.departments ?? departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable />
        </UFormField>
        <template v-if="showComputerSpecs">
          <UFormField label="Prosesor">
            <CreatableSelect v-model="form.processor" :options="processorOptions" storage-key="asset-processors" migrate-to="asset-processor-types" placeholder="Pilih atau tambah prosesor" deletable />
          </UFormField>
          <UFormField label="Tipe Prosesor">
            <SpecTypeInput v-model="form.processor_type" storage-key="asset-processor-types" placeholder="cth. Intel(R) Core(TM) Ultra 7 355" empty-label="Ketik tipe prosesor baru" />
          </UFormField>
          <UFormField label="RAM">
            <CreatableSelect v-model="form.ram" :options="ramOptions" storage-key="asset-rams" placeholder="Pilih atau tambah RAM" />
          </UFormField>
          <UFormField label="GPU">
            <CreatableSelect v-model="form.gpu" :options="gpuOptions" storage-key="asset-gpus" migrate-to="asset-gpu-types" placeholder="Pilih atau tambah GPU" deletable />
          </UFormField>
          <UFormField label="Tipe GPU">
            <SpecTypeInput v-model="form.gpu_type" storage-key="asset-gpu-types" placeholder="cth. NVIDIA GeForce RTX 4050" empty-label="Ketik tipe GPU baru" />
          </UFormField>
          <UFormField label="Storage">
            <CreatableSelect v-model="form.storage" :options="storageOptions" storage-key="asset-storages" placeholder="Pilih atau tambah storage" deletable />
          </UFormField>
        </template>
        <UFormField label="Harga Beli (Rp)">
          <MoneyInput v-model="form.price" />
        </UFormField>
        <UFormField label="Kondisi">
          <CreatableSelect v-model="form.condition" :options="lists?.conditions ?? conditions" storage-key="asset-conditions" placeholder="Pilih atau tambah kondisi" :clearable="false" />
        </UFormField>
        <UFormField label="Status">
          <CreatableSelect v-model="form.status" :options="lists?.statuses ?? statuses" storage-key="asset-statuses" placeholder="Pilih atau tambah status" :clearable="false" />
        </UFormField>
        <UFormField label="Lokasi">
          <CreatableSelect v-model="form.location" :options="locationItems(form.location)" storage-key="asset-locations" placeholder="Pilih atau tambah lokasi" :clearable="false" />
        </UFormField>
        <UFormField label="Tanggal Beli" required>
          <AppDatePicker v-model="form.purchase_date" />
        </UFormField>
        <UFormField label="Garansi Berakhir">
          <AppDatePicker v-model="form.warranty_end" clearable placeholder="Opsional" />
        </UFormField>
        <ImagePicker v-model:files="imageFiles" v-model:removed="removedImages" :images="asset.images" />
        <p v-if="formError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error sm:col-span-2">{{ formError }}</p>
        <div class="flex justify-end gap-2 sm:col-span-2">
          <UButton :to="hardwareAssetPath(asset, 'preview')" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>

    <AssignedParts v-if="showAssignment" :parts="asset.assigned_parts" :assignee="asset.assigned_to" />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="border-b border-default px-4 py-3">
        <h2 class="text-base font-semibold">History perbaikan</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[32rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3 font-semibold">Vendor</th>
              <th class="px-4 py-3 font-semibold">Mulai</th>
              <th class="px-4 py-3 font-semibold">Selesai</th>
              <th class="px-4 py-3 font-semibold">Status</th>
              <th class="px-4 py-3 font-semibold">Catatan kerusakan</th>
              <th class="px-4 py-3 text-right font-semibold">Biaya</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!repairs?.data.length">
              <td colspan="6" class="px-4 py-8 text-center text-dimmed">Belum ada history perbaikan.</td>
            </tr>
            <tr v-for="row in repairs?.data" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">{{ row.vendor }}</td>
              <td class="px-4 py-3">{{ formatDate(row.started_on) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.completed_on) }}</td>
              <td class="px-4 py-3">{{ repairStatusLabel(row.status) }}</td>
              <td class="max-w-56 truncate px-4 py-3 text-muted">{{ row.notes || '-' }}</td>
              <td class="px-4 py-3 text-right">{{ rupiah.format(row.cost) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
