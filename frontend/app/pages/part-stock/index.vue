<script setup lang="ts">
import type { Part } from '~/types/operations'
import type { MediaImage } from '~/types/media'
import { partStockPath } from '~/utils/format'
import { companyBrand, companyFilterItems, companySelectItems, companyValue } from '~/utils/companyBrand'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { syncImages } = useMedia()
const { current, defaultCompany, list } = useAppSettings()
const imageFiles = ref<File[]>([])
const removedImages = ref<MediaImage[]>([])
const search = ref('')
const location = ref('all')
const company = ref('all')
const locationFilterItems = computed(() => [{ label: 'Semua lokasi', value: 'all' }, ...list('locations').map(value => ({ label: value, value }))])
const open = ref(false)
const today = new Date().toISOString().slice(0, 10)
const form = reactive({ name: '', serial: '', category: 'RAM', company: companyValue('aeris'), spec: '', quantity: 1, location: 'Warehouse', assigned_to: '', purchase_date: today, notes: '' })
const draft = useFormDraft('part-create-draft', form, () => open.value)

const { data, status } = useApiFetch<{ data: Part[] }>(`${apiBase}/parts`, {
  lazy: true,
  server: false,
  query: computed(() => ({
    search: search.value || undefined,
    location: location.value === 'all' ? undefined : location.value,
    company: company.value === 'all' ? undefined : company.value
  })),
  watch: [version, search, location, company]
})

function startCreate() {
  if (!draft.restore()) {
    const defaults = current()
    Object.assign(form, { name: '', serial: '', category: defaults.default_part_category, company: defaultCompany(), spec: '', quantity: 1, location: defaults.default_location, assigned_to: '', purchase_date: today, notes: '' })
    imageFiles.value = []
    removedImages.value = []
  }
  open.value = true
}

async function save() {
  const saved = await send<Part>('/parts', { method: 'POST', body: { ...form, assigned_to: form.assigned_to || null } })
  await syncImages('parts', saved.id, imageFiles.value, removedImages.value)
  toast.add({ title: 'Part disimpan', color: 'success' })
  open.value = false
  draft.clear()
}

async function remove(part: Part) {
  const ok = await confirmDelete({
    title: 'Hapus part?',
    description: `${part.name} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(`/parts/${part.id}`, { method: 'DELETE' })
  toast.add({ title: 'Part dipindahkan ke Trash Bin', color: 'success' })
}

useSeoMeta({ title: 'Part Stock · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Part Stock</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Part Stock</h1>
        <p class="mt-1 text-sm text-muted">Part cadangan sebelum dipasang ke perangkat karyawan.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons
          menu="part-stock"
          :query="{
            search: search || undefined,
            location: location === 'all' ? undefined : location,
            company: company === 'all' ? undefined : company
          }"
        />
        <UButton icon="i-lucide-plus" label="Tambah part" @click="startCreate" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.data.length ?? 0 }} jenis part</p>
        <div class="flex w-full flex-col gap-3 sm:ms-auto sm:w-auto sm:flex-row">
          <USelect v-model="company" :items="companyFilterItems" class="w-full sm:w-48" />
          <USelect v-model="location" :items="locationFilterItems" class="w-full sm:w-48" />
          <UInput v-model="search" icon="i-lucide-search" placeholder="Cari part, serial, barcode, user..." class="w-full sm:w-72" />
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[56rem] text-left text-sm">
          <thead class="border-b border-default text-highlighted">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Part</th>
              <th class="px-4 py-3.5 font-semibold">Serial number</th>
              <th class="px-4 py-3.5 font-semibold">Barcode</th>
              <th class="px-4 py-3.5 font-semibold">Brand</th>
              <th class="px-4 py-3.5 font-semibold">Kategori</th>
              <th class="px-4 py-3.5 font-semibold">Spesifikasi</th>
              <th class="px-4 py-3.5 font-semibold">Qty</th>
              <th class="px-4 py-3.5 font-semibold">Lokasi</th>
              <th class="px-4 py-3.5 font-semibold">Pengguna</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="10" class="px-4 py-12 text-center text-dimmed">Belum ada part.</td>
            </tr>
            <tr
              v-for="part in data?.data"
              :key="part.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(partStockPath(part, 'preview'))"
            >
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <RowThumb :images="part.images" :alt="part.name" />
                  <div>
                    <div class="font-medium">{{ part.name }}</div>
                    <div class="font-mono text-xs text-dimmed">{{ part.code }}</div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 font-mono text-xs">{{ part.serial || '-' }}</td>
              <td class="px-4 py-3 font-mono text-xs">{{ part.barcode || '-' }}</td>
              <td class="px-4 py-3">{{ companyBrand(part.company).label }}</td>
              <td class="px-4 py-3">{{ part.category }}</td>
              <td class="px-4 py-3 text-muted">{{ part.spec || '-' }}</td>
              <td class="px-4 py-3 font-medium">{{ part.quantity }}</td>
              <td class="px-4 py-3">{{ part.location || '-' }}</td>
              <td class="px-4 py-3">{{ part.assigned_to || 'Belum di-assign' }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex items-center justify-end gap-3">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="partStockPath(part, 'preview')" />
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" :to="partStockPath(part, 'manage')" />
                  <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" aria-label="Hapus" @click="remove(part)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal v-model:open="open" title="Tambah part" :dismissible="false">
      <template #body>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
          <UFormField label="Nama" required class="sm:col-span-2"><UInput v-model="form.name" class="w-full" /></UFormField>
          <UFormField label="Serial number" required class="sm:col-span-2"><UInput v-model="form.serial" required class="w-full font-mono" /></UFormField>
          <UFormField label="Brand" required><USelect v-model="form.company" :items="companySelectItems" class="w-full" /></UFormField>
          <UFormField label="Kategori"><CreatableSelect v-model="form.category" :options="partCategories" storage-key="part-categories" placeholder="Pilih atau tambah kategori" :clearable="false" deletable /></UFormField>
          <UFormField label="Jumlah"><UInput v-model.number="form.quantity" type="number" min="0" class="w-full" /></UFormField>
          <UFormField label="Spesifikasi" class="sm:col-span-2"><UInput v-model="form.spec" class="w-full" /></UFormField>
          <UFormField label="Lokasi"><USelect v-model="form.location" :items="locationItems(form.location)" class="w-full" /></UFormField>
          <UFormField label="Tanggal beli" required><AppDatePicker v-model="form.purchase_date" /></UFormField>
          <UFormField label="Pengguna" class="sm:col-span-2">
            <LarkUserSelect v-model="form.assigned_to" clearable placeholder="Kosongkan jika belum di-assign" />
          </UFormField>
          <UFormField label="Catatan" class="sm:col-span-2"><UInput v-model="form.notes" class="w-full" /></UFormField>
          <ImagePicker v-model:files="imageFiles" v-model:removed="removedImages" />
          <div class="flex justify-end gap-2 sm:col-span-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
