<script setup lang="ts">
import type { Part } from '~/types/operations'
import type { MediaImage } from '~/types/media'
import { serialFromPartSlug } from '~/utils/format'
import { companySelectItems, companyValue } from '~/utils/companyBrand'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { refresh } = useOperations()
const { syncImages } = useMedia()
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])

const { data: part, status, error } = useApiFetch<Part>(
  () => `${config.public.apiBase}/parts/${encodeURIComponent(serialFromPartSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const saving = ref(false)
const formError = ref('')
const form = reactive({
  name: '',
  serial: '',
  category: 'RAM',
  company: companyValue('aeris'),
  spec: '',
  quantity: 1,
  location: 'Warehouse',
  assigned_to: '',
  purchase_date: '',
  notes: ''
})
const draft = useFormDraft(`part-edit-${String(route.params.slug)}`, form)

watch(part, (value) => {
  if (!value) return
  Object.assign(form, {
    name: value.name,
    serial: value.serial ?? '',
    category: value.category,
    company: companyValue(value.company),
    spec: value.spec ?? '',
    quantity: value.quantity,
    location: value.location || 'Warehouse',
    assigned_to: value.assigned_to ?? '',
    purchase_date: value.purchase_date ?? '',
    notes: value.notes ?? ''
  })
  draft.restore()
}, { immediate: true })

async function save() {
  if (!part.value) return
  saving.value = true
  formError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/parts/${part.value.id}`, {
      method: 'PUT',
      body: { ...form, assigned_to: form.assigned_to || null }
    })
    await syncImages('parts', part.value.id, imageFiles.value, removedImages.value)
    refresh()
    draft.clear()
    toast.add({ title: 'Part diperbarui', color: 'success' })
    await navigateTo('/part-stock')
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    formError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan' : 'Gagal menyimpan part'
  } finally {
    saving.value = false
  }
}

useSeoMeta({ title: () => part.value ? `Edit ${part.value.name} · Space Asset` : 'Edit part · Space Asset' })
</script>

<template>
  <div v-if="!part && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-40" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 6" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !part" color="error" title="Part tidak ditemukan" description="Part ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Part Stock / Edit</p>
        <CopyHeading :value="part.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ part.code }} · {{ part.serial }}</p>
      </div>
      <UButton to="/part-stock" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
    </div>

    <UCard>
      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
        <UFormField label="Nama" required class="sm:col-span-2">
          <UInput v-model="form.name" class="w-full" />
        </UFormField>
        <UFormField label="Serial number" required class="sm:col-span-2">
          <UInput v-model="form.serial" required class="w-full font-mono" />
        </UFormField>
        <UFormField label="Brand" required>
          <USelect v-model="form.company" :items="companySelectItems" class="w-full" />
        </UFormField>
        <UFormField label="Kategori">
          <CreatableSelect v-model="form.category" :options="partCategories" storage-key="part-categories" placeholder="Pilih atau tambah kategori" :clearable="false" deletable />
        </UFormField>
        <UFormField label="Jumlah">
          <UInput v-model.number="form.quantity" type="number" min="0" class="w-full" />
        </UFormField>
        <UFormField label="Spesifikasi" class="sm:col-span-2">
          <UInput v-model="form.spec" class="w-full" />
        </UFormField>
        <UFormField label="Lokasi">
          <USelect v-model="form.location" :items="locationItems(form.location)" class="w-full" />
        </UFormField>
        <UFormField label="Tanggal beli" required>
          <AppDatePicker v-model="form.purchase_date" />
        </UFormField>
        <UFormField label="Pengguna" class="sm:col-span-2">
          <LarkUserSelect v-model="form.assigned_to" clearable placeholder="Kosongkan jika belum di-assign" />
        </UFormField>
        <UFormField label="Catatan">
          <UInput v-model="form.notes" class="w-full" />
        </UFormField>
        <UFormField label="Barcode" class="sm:col-span-2">
          <UInput :model-value="part.barcode || ''" disabled class="w-full font-mono" />
        </UFormField>
        <ImagePicker v-model:files="imageFiles" v-model:removed="removedImages" :images="part.images" />
        <p v-if="formError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error sm:col-span-2">{{ formError }}</p>
        <div class="flex justify-end gap-2 sm:col-span-2">
          <UButton to="/part-stock" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>
  </div>
</template>
