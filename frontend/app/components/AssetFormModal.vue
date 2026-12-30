<script setup lang="ts">
import type { Meta } from '~/types/inventory'
import { companySelectItems, companyValue } from '~/utils/companyBrand'
import { isComputerCategory, needsAssignment } from '~/utils/inventory'

import type { MediaImage } from '~/types/media'

const config = useRuntimeConfig()
const toast = useToast()
const { formOpen, editing, createCategory, bump } = useInventory()
const { data: meta } = useMetaData()
const { syncImages } = useMedia()
const { current, defaultCompany, warrantyEnd } = useAppSettings()

const error = ref('')
const saving = ref(false)
const today = new Date().toISOString().slice(0, 10)
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])

function blank() {
  const defaults = current()
  return {
    name: '',
    category: createCategory.value || defaults.lists.categories[0] || 'Laptop',
    brand: '',
    company: defaultCompany(),
    processor: '',
    processor_type: '',
    ram: '',
    storage: '',
    gpu: '',
    gpu_type: '',
    barcode: '',
    serial: '',
    price: '',
    status: defaults.default_status,
    condition: defaults.default_condition,
    department: defaults.default_department,
    assigned_to: '',
    location: defaults.default_location,
    purchase_date: today,
    warranty_end: warrantyEnd()
  }
}

const form = reactive(blank())
const draft = useFormDraft('asset-create-draft', form, () => formOpen.value && !editing.value)

watch(formOpen, (open) => {
  error.value = ''
  if (!open) return
  const asset = editing.value
  if (asset) {
    imageFiles.value = []
    removedImages.value = []
    Object.assign(form, {
      name: asset.name,
      category: asset.category,
      brand: asset.brand,
      company: companyValue(asset.company),
      processor: asset.processor ?? '',
      processor_type: asset.processor_type ?? '',
      ram: asset.ram ?? '',
      storage: asset.storage ?? '',
      gpu: asset.gpu ?? '',
      gpu_type: asset.gpu_type ?? '',
      barcode: asset.barcode ?? '',
      serial: asset.serial,
      price: asset.price ?? '',
      status: asset.status,
      condition: asset.condition,
      department: asset.department,
      assigned_to: asset.assigned_to ?? '',
      location: asset.location,
      purchase_date: asset.purchase_date,
      warranty_end: asset.warranty_end ?? ''
    })
    return
  }
  if (!draft.restore()) {
    Object.assign(form, blank())
    imageFiles.value = []
    removedImages.value = []
  }
})

const lists = computed(() => meta.value as Meta | null)
const showComputerSpecs = computed(() => isComputerCategory(form.category))
const showAssignment = computed(() => needsAssignment(form.category))

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const priceDigits = String(form.price).replace(/\D/g, '')
    const body = { ...form, price: priceDigits ? Number(priceDigits) : null, assigned_to: showAssignment.value ? (form.assigned_to || null) : null, warranty_end: form.warranty_end || null, processor: form.processor || null, processor_type: form.processor_type || null, ram: form.ram || null, storage: form.storage || null, gpu: form.gpu || null, gpu_type: form.gpu_type || null, barcode: form.barcode || null }
    const id = editing.value?.id
    const saved = await apiFetch<{ id?: number, data?: { id: number } }>(id ? `${config.public.apiBase}/assets/${id}` : `${config.public.apiBase}/assets`, {
      method: id ? 'PUT' : 'POST',
      body
    })
    await syncImages('assets', saved.data?.id ?? saved.id ?? id!, imageFiles.value, removedImages.value)
    toast.add({ title: id ? 'Aset diperbarui' : 'Aset berhasil ditambahkan', color: 'success' })
    formOpen.value = false
    if (!id) draft.clear()
    Object.assign(form, blank())
    imageFiles.value = []
    bump()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    error.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan' : 'Gagal menyimpan aset'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="formOpen"
    :title="editing ? `Edit Aset ${editing.code}` : 'Tambah Aset'"
    :description="editing ? editing.name : 'Isi data perangkat keras baru'"
    :dismissible="false"
    :ui="{ content: 'sm:max-w-3xl' }"
  >
    <template #body>
      <form id="asset-form" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3" @submit.prevent="submit">
        <UFormField label="Nama / Model" required class="sm:col-span-2 lg:col-span-3">
          <UInput v-model="form.name" class="w-full" placeholder="cth. Dell Latitude 5440" />
        </UFormField>
        <UFormField label="Kategori" required>
          <USelect v-model="form.category" :items="lists?.categories ?? []" class="w-full" />
        </UFormField>
        <UFormField label="Merek" required>
          <UInput v-model="form.brand" class="w-full" />
        </UFormField>
        <UFormField label="Brand" required>
          <USelect v-model="form.company" :items="companySelectItems" class="w-full" />
        </UFormField>
        <UFormField label="Status">
          <CreatableSelect v-model="form.status" :options="lists?.statuses ?? statuses" storage-key="asset-statuses" placeholder="Pilih atau tambah status" :clearable="false" />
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
          <UInput v-model="form.barcode" class="w-full font-mono" placeholder="Otomatis jika kosong" />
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
        <UFormField label="Divisi">
          <CreatableSelect v-model="form.department" :options="lists?.departments ?? departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable />
        </UFormField>
        <UFormField v-if="showAssignment" label="Pengguna">
          <LarkUserSelect v-model="form.assigned_to" clearable placeholder="Kosongkan jika belum di-assign" />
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
        <ImagePicker v-model:files="imageFiles" v-model:removed="removedImages" :images="editing?.images" compact />
        <p v-if="error" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error col-span-full">{{ error }}</p>
      </form>
    </template>
    <template #footer>
      <div class="flex w-full justify-end gap-2">
        <UButton color="neutral" variant="outline" label="Batal" @click="formOpen = false" />
        <UButton type="submit" form="asset-form" :loading="saving" :label="editing ? 'Simpan Perubahan' : 'Simpan Aset'" />
      </div>
    </template>
  </UModal>
</template>
