<script setup lang="ts">
import type { Asset, Meta } from '~/types/inventory'
import type { MediaImage } from '~/types/media'
import { barcodeFromStockSlug, hardwareAssetPath } from '~/utils/format'
import { inventoryGroupForCategory, inventoryListPath, isComputerCategory, needsAssignment } from '~/utils/inventory'
import { companySelectItems, companyValue } from '~/utils/companyBrand'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const { syncImages } = useMedia()
const { data: meta } = useMetaData()
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])

const { data: asset, status, error } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/stock-laptops/${encodeURIComponent(barcodeFromStockSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const saving = ref(false)
const formError = ref('')
const form = reactive({
  name: '',
  category: 'Laptop',
  brand: '',
  company: companyValue('aeris'),
  processor: '',
  processor_type: '',
  ram: '',
  storage: '',
  gpu: '',
  gpu_type: '',
  barcode: '',
  serial: '',
  price: '',
  status: 'Tersedia',
  condition: 'Baik',
  department: 'IT',
  assigned_to: '',
  location: 'Warehouse',
  purchase_date: '',
  warranty_end: ''
})

const draft = useFormDraft(`stock-laptop-edit-${String(route.params.slug)}`, form)

watch(asset, (value) => {
  if (!value) return
  Object.assign(form, {
    name: value.name,
    category: value.category,
    brand: value.brand,
    company: companyValue(value.company),
    processor: value.processor ?? '',
    processor_type: value.processor_type ?? '',
    ram: value.ram ?? '',
    storage: value.storage ?? '',
    gpu: value.gpu ?? '',
    gpu_type: value.gpu_type ?? '',
    barcode: value.barcode || value.code,
    serial: value.serial,
    price: value.price ?? '',
    status: value.status,
    condition: value.condition,
    department: value.department,
    assigned_to: value.assigned_to ?? '',
    location: value.location,
    purchase_date: value.purchase_date,
    warranty_end: value.warranty_end ?? ''
  })
  draft.restore()
}, { immediate: true })

const lists = computed(() => meta.value as Meta | null)
const showComputerSpecs = computed(() => isComputerCategory(form.category))
const showAssignment = computed(() => needsAssignment(form.category))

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
        status: showAssignment.value && form.assigned_to ? 'Dipakai' : form.status,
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
    toast.add({ title: 'Perangkat diperbarui', color: 'success' })
    await navigateTo(saved.placement === 'stock' ? inventoryListPath(saved) : hardwareAssetPath(saved, 'preview'))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    formError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan' : (data?.message || 'Gagal menyimpan laptop')
  } finally {
    saving.value = false
  }
}

useSeoMeta({ title: () => asset.value ? `Edit ${asset.value.name} · Space Asset` : 'Edit laptop · Space Asset' })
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

  <UAlert v-else-if="error || !asset" color="error" title="Laptop tidak ditemukan" description="Data stok ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / {{ inventoryGroupForCategory(asset.category).label }} / Edit</p>
        <CopyHeading :value="asset.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <UButton :to="inventoryListPath(asset)" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
    </div>

    <UAlert v-if="asset.placement && asset.placement !== 'stock'" color="warning" title="Laptop ini tidak ada di stok" description="Perangkat yang sudah dipakai tidak dikelola dari halaman ini." />

    <UCard v-else>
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
        <UFormField label="Barcode">
          <UInput v-model="form.barcode" class="w-full font-mono" />
        </UFormField>
        <UFormField label="Serial Number" required>
          <UInput v-model="form.serial" class="w-full font-mono" />
        </UFormField>
        <UFormField label="Harga Beli (Rp)">
          <MoneyInput v-model="form.price" />
        </UFormField>
        <UFormField label="Kondisi">
          <CreatableSelect v-model="form.condition" :options="lists?.conditions ?? conditions" storage-key="asset-conditions" placeholder="Pilih atau tambah kondisi" :clearable="false" />
        </UFormField>
        <UFormField label="Status">
          <CreatableSelect v-model="form.status" :options="lists?.statuses ?? statuses" storage-key="asset-statuses" placeholder="Pilih atau tambah status" :clearable="false" />
        </UFormField>
        <UFormField label="Divisi">
          <CreatableSelect v-model="form.department" :options="lists?.departments ?? departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable />
        </UFormField>
        <UFormField v-if="showAssignment" label="Pengguna" class="sm:col-span-2">
          <LarkUserSelect v-model="form.assigned_to" clearable placeholder="Kosongkan jika masih di stok" />
        </UFormField>
        <UFormField label="Lokasi" class="sm:col-span-2">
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
          <UButton :to="inventoryListPath(asset)" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>
  </div>
</template>
