<script setup lang="ts">
import type { Asset, Meta } from '~/types/inventory'
import type { MediaImage } from '~/types/media'
import { barcodeFromStockSlug, hardwareAssetPath } from '~/utils/format'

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
  processor: '',
  ram: '',
  storage: '',
  barcode: '',
  serial: '',
  price: 0,
  status: 'Tersedia',
  condition: 'Baik',
  department: 'IT',
  assigned_to: '',
  location: 'Warehouse',
  purchase_date: '',
  warranty_end: ''
})

watch(asset, (value) => {
  if (!value) return
  Object.assign(form, {
    name: value.name,
    category: value.category,
    brand: value.brand,
    processor: value.processor ?? '',
    ram: value.ram ?? '',
    storage: value.storage ?? '',
    barcode: value.barcode || value.code,
    serial: value.serial,
    price: value.price,
    status: value.status,
    condition: value.condition,
    department: value.department,
    assigned_to: value.assigned_to ?? '',
    location: value.location,
    purchase_date: value.purchase_date,
    warranty_end: value.warranty_end ?? ''
  })
}, { immediate: true })

const lists = computed(() => meta.value as Meta | null)

async function save() {
  if (!asset.value) return
  saving.value = true
  formError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/assets/${asset.value.id}`, {
      method: 'PUT',
      body: {
        ...form,
        price: Number(form.price) || 0,
        assigned_to: form.assigned_to || null,
        status: form.assigned_to ? 'Dipakai' : form.status,
        warranty_end: form.warranty_end || null,
        processor: form.processor || null,
        ram: form.ram || null,
        storage: form.storage || null,
        barcode: form.barcode || null
      }
    })
    await syncImages('assets', asset.value.id, imageFiles.value, removedImages.value)
    bump()
    toast.add({ title: 'Laptop diperbarui', color: 'success' })
    await navigateTo(form.assigned_to ? hardwareAssetPath({ ...asset.value, barcode: form.barcode || asset.value.barcode }, 'preview') : '/stock-laptop')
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
        <p class="text-xs text-dimmed">Beranda / Stock Laptop / Edit</p>
        <CopyHeading :value="asset.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <UButton to="/stock-laptop" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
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
        <UFormField label="Kategori">
          <USelect v-model="form.category" :items="lists?.categories ?? ['Laptop']" class="w-full" />
        </UFormField>
        <UFormField label="Prosesor">
          <UInput v-model="form.processor" class="w-full" placeholder="cth. Intel Core i5" />
        </UFormField>
        <UFormField label="RAM">
          <UInput v-model="form.ram" class="w-full" placeholder="cth. 16GB" />
        </UFormField>
        <UFormField label="Storage" class="sm:col-span-2">
          <UInput v-model="form.storage" class="w-full" placeholder="cth. 512GB SSD" />
        </UFormField>
        <UFormField label="Barcode">
          <UInput v-model="form.barcode" class="w-full font-mono" />
        </UFormField>
        <UFormField label="Serial Number" required>
          <UInput v-model="form.serial" class="w-full font-mono" />
        </UFormField>
        <UFormField label="Harga Beli (Rp)" required>
          <UInput v-model.number="form.price" type="number" min="0" class="w-full" />
        </UFormField>
        <UFormField label="Kondisi">
          <USelect v-model="form.condition" :items="lists?.conditions ?? ['Baik', 'Cukup', 'Buruk']" class="w-full" />
        </UFormField>
        <UFormField label="Status">
          <USelect v-model="form.status" :items="lists?.statuses ?? ['Tersedia']" class="w-full" />
        </UFormField>
        <UFormField label="Departemen">
          <USelect v-model="form.department" :items="lists?.departments ?? ['IT']" class="w-full" />
        </UFormField>
        <UFormField label="Pengguna" class="sm:col-span-2">
          <LarkUserSelect v-model="form.assigned_to" clearable placeholder="Kosongkan jika masih di stok" />
        </UFormField>
        <UFormField label="Lokasi" class="sm:col-span-2">
          <USelect v-model="form.location" :items="locationItems(form.location)" class="w-full" />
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
          <UButton to="/stock-laptop" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>
  </div>
</template>
