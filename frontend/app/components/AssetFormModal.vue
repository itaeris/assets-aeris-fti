<script setup lang="ts">
import type { Meta } from '~/types/inventory'

import type { MediaImage } from '~/types/media'

const config = useRuntimeConfig()
const toast = useToast()
const { formOpen, editing, bump } = useInventory()
const { data: meta } = useMetaData()
const { syncImages } = useMedia()

const error = ref('')
const saving = ref(false)
const today = new Date().toISOString().slice(0, 10)
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])

function blank() {
  const end = new Date()
  end.setFullYear(end.getFullYear() + 3)
  return {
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
    purchase_date: today,
    warranty_end: end.toISOString().slice(0, 10)
  }
}

const form = reactive(blank())

watch(formOpen, (open) => {
  error.value = ''
  imageFiles.value = []
  removedImages.value = []
  const asset = editing.value
  if (!open) return
  Object.assign(form, asset
    ? {
        name: asset.name,
        category: asset.category,
        brand: asset.brand,
        processor: asset.processor ?? '',
        ram: asset.ram ?? '',
        storage: asset.storage ?? '',
        barcode: asset.barcode ?? '',
        serial: asset.serial,
        price: asset.price,
        status: asset.status,
        condition: asset.condition,
        department: asset.department,
        assigned_to: asset.assigned_to ?? '',
        location: asset.location,
        purchase_date: asset.purchase_date,
        warranty_end: asset.warranty_end ?? ''
      }
    : blank())
})

const lists = computed(() => meta.value as Meta | null)

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const body = { ...form, price: Number(form.price) || 0, assigned_to: form.assigned_to || null, warranty_end: form.warranty_end || null, processor: form.processor || null, ram: form.ram || null, storage: form.storage || null, barcode: form.barcode || null }
    const id = editing.value?.id
    const saved = await apiFetch<{ id?: number, data?: { id: number } }>(id ? `${config.public.apiBase}/assets/${id}` : `${config.public.apiBase}/assets`, {
      method: id ? 'PUT' : 'POST',
      body
    })
    await syncImages('assets', saved.data?.id ?? saved.id ?? id!, imageFiles.value, removedImages.value)
    toast.add({ title: id ? 'Aset diperbarui' : 'Aset berhasil ditambahkan', color: 'success' })
    formOpen.value = false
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
        <UFormField label="Status">
          <USelect v-model="form.status" :items="lists?.statuses ?? []" class="w-full" />
        </UFormField>
        <UFormField label="Prosesor">
          <UInput v-model="form.processor" class="w-full" placeholder="cth. Intel Core i5" />
        </UFormField>
        <UFormField label="RAM">
          <UInput v-model="form.ram" class="w-full" placeholder="cth. 16GB" />
        </UFormField>
        <UFormField label="Storage">
          <UInput v-model="form.storage" class="w-full" placeholder="cth. 512GB SSD" />
        </UFormField>
        <UFormField label="Barcode">
          <UInput v-model="form.barcode" class="w-full font-mono" placeholder="Otomatis jika kosong" />
        </UFormField>
        <UFormField label="Serial Number" required>
          <UInput v-model="form.serial" class="w-full font-mono" />
        </UFormField>
        <UFormField label="Harga Beli (Rp)" required>
          <UInput v-model.number="form.price" type="number" min="0" step="1000" class="w-full" />
        </UFormField>
        <UFormField label="Kondisi">
          <USelect v-model="form.condition" :items="lists?.conditions ?? []" class="w-full" />
        </UFormField>
        <UFormField label="Departemen">
          <USelect v-model="form.department" :items="lists?.departments ?? []" class="w-full" />
        </UFormField>
        <UFormField label="Pengguna">
          <LarkUserSelect v-model="form.assigned_to" clearable placeholder="Kosongkan jika belum di-assign" />
        </UFormField>
        <UFormField label="Lokasi">
          <USelect v-model="form.location" :items="locationItems(form.location)" class="w-full" />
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
