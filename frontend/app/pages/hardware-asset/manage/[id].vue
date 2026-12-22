<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import type { MediaImage } from '~/types/media'
import { stockLaptopPath } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const { syncImages } = useMedia()
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])

const { data: asset, status, error } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/assets/${route.params.id}`,
  { lazy: true, server: false, watch: [() => route.params.id] }
)

const saving = ref(false)
const formError = ref('')
const form = reactive({
  assigned_to: '',
  department: 'IT',
  location: 'Headquarter',
  condition: 'Baik',
  processor: '',
  ram: '',
  storage: '',
  barcode: ''
})

watch(asset, async (value) => {
  if (!value) return

  if (value.placement === 'stock') {
    await navigateTo(stockLaptopPath(value, 'manage'), { replace: true })
    return
  }

  Object.assign(form, {
    assigned_to: value.assigned_to ?? '',
    department: value.department,
    location: value.location,
    condition: value.condition,
    processor: value.processor ?? '',
    ram: value.ram ?? '',
    storage: value.storage ?? '',
    barcode: value.barcode || value.code
  })
}, { immediate: true })

async function save() {
  if (!asset.value) return
  saving.value = true
  formError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/hardware-assets/${asset.value.id}`, {
      method: 'PUT',
      body: {
        ...form,
        processor: form.processor || null,
        ram: form.ram || null,
        storage: form.storage || null,
        barcode: form.barcode || null
      }
    })
    await syncImages('assets', asset.value.id, imageFiles.value, removedImages.value)
    bump()
    toast.add({ title: 'Hardware diperbarui', color: 'success' })
    await navigateTo(`/hardware-asset/preview/${asset.value.id}`)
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
        <p class="text-xs text-dimmed">Beranda / Hardware Asset / Edit</p>
        <CopyHeading :value="asset.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
      </div>
      <UButton :to="`/hardware-asset/preview/${asset.id}`" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
    </div>

    <UCard>
      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
        <UFormField label="Pengguna" required>
          <LarkUserSelect v-model="form.assigned_to" placeholder="Pilih pengguna dari Lark" />
        </UFormField>
        <UFormField label="Departemen">
          <USelect v-model="form.department" :items="departments" class="w-full" />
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
        <UFormField label="Kondisi">
          <USelect v-model="form.condition" :items="conditions" class="w-full" />
        </UFormField>
        <UFormField label="Lokasi" class="sm:col-span-2">
          <USelect v-model="form.location" :items="locationItems(form.location)" class="w-full" />
        </UFormField>
        <ImagePicker v-model:files="imageFiles" v-model:removed="removedImages" :images="asset.images" />
        <p v-if="formError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error sm:col-span-2">{{ formError }}</p>
        <div class="flex justify-end gap-2 sm:col-span-2">
          <UButton :to="`/hardware-asset/preview/${asset.id}`" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>
  </div>
</template>
