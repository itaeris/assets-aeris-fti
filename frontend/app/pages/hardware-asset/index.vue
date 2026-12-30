<script setup lang="ts">
import type { Asset, Page } from '~/types/inventory'
import { assetSpecs, hardwareAssetPath, statusColor } from '~/utils/format'
import { companyBrand, companyFilterItems } from '~/utils/companyBrand'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const search = ref('')
const company = ref('all')
const editing = ref<Asset | null>(null)
const barcodeAsset = ref<Asset | null>(null)
const form = reactive({ assigned_to: '', department: 'IT', location: '', condition: 'Baik', processor: '', processor_type: '', ram: '', storage: '', gpu: '', gpu_type: '', barcode: '' })
const barcode = ref('')

const { data, status } = useApiFetch<Page<Asset>>(`${apiBase}/hardware-assets`, {
  lazy: true,
  server: false,
  query: computed(() => ({ search: search.value || undefined, company: company.value === 'all' ? undefined : company.value, per_page: 50 })),
  watch: [version, search, company]
})

function startEdit(asset: Asset) {
  editing.value = asset
  Object.assign(form, {
    assigned_to: asset.assigned_to ?? '',
    department: asset.department,
    location: asset.location,
    condition: asset.condition,
    processor: asset.processor ?? '',
    processor_type: asset.processor_type ?? '',
    ram: asset.ram ?? '',
    storage: asset.storage ?? '',
    gpu: asset.gpu ?? '',
    gpu_type: asset.gpu_type ?? '',
    barcode: asset.barcode || asset.code
  })
}

async function save() {
  if (!editing.value) return
  await send(`/hardware-assets/${editing.value.id}`, { method: 'PUT', body: form })
  toast.add({ title: 'Hardware diperbarui', color: 'success' })
  editing.value = null
}

async function saveBarcode() {
  if (!barcodeAsset.value) return
  await send(`/hardware-assets/${barcodeAsset.value.id}/barcode`, { method: 'PUT', body: { barcode: barcode.value } })
  toast.add({ title: 'Barcode diperbarui', color: 'success' })
  barcodeAsset.value = null
}

async function remove(asset: Asset) {
  const ok = await confirmDelete({
    title: 'Hapus hardware?',
    description: `${asset.name} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(`/hardware-assets/${asset.id}`, { method: 'DELETE' })
  toast.add({ title: 'Hardware dipindahkan ke Trash Bin', color: 'success' })
}

useSeoMeta({ title: 'Hardware Asset · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Hardware Asset</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Hardware Asset</h1>
        <p class="mt-1 text-sm text-muted">Perangkat yang sedang dipakai karyawan. Barcode bisa diperbarui tim GA.</p>
      </div>
      <ExportButtons
        menu="hardware-asset"
        :query="{
          search: search || undefined,
          company: company === 'all' ? undefined : company
        }"
      />
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.meta.total ?? 0 }} perangkat aktif</p>
        <div class="flex w-full flex-col gap-3 sm:ms-auto sm:w-auto sm:flex-row">
          <USelect v-model="company" :items="companyFilterItems" class="w-full sm:w-48" />
          <UInput v-model="search" icon="i-lucide-search" placeholder="Cari pemegang, divisi, serial, barcode..." class="w-full sm:w-80" />
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[52rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Pemegang</th>
              <th class="px-4 py-3.5 font-semibold">Divisi</th>
              <th class="px-4 py-3.5 font-semibold">Spesifikasi</th>
              <th class="px-4 py-3.5 font-semibold">Kondisi</th>
              <th class="px-4 py-3.5 font-semibold">Brand</th>
              <th class="px-4 py-3.5 font-semibold">Barcode</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="8" class="px-4 py-12 text-center text-dimmed">Belum ada hardware yang dipakai.</td>
            </tr>
            <tr
              v-for="asset in data?.data"
              :key="asset.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(hardwareAssetPath(asset, 'preview'))"
            >
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <RowThumb :images="asset.images" :alt="asset.name" />
                  <div>
                    <div class="flex flex-wrap items-center gap-2">
                      <div class="font-medium">{{ asset.name }}</div>
                      <UBadge v-if="asset.placement === 'repair' || asset.status === 'Perbaikan'" :color="statusColor.Perbaikan" variant="subtle">Perbaikan</UBadge>
                    </div>
                    <div class="font-mono text-xs text-dimmed">{{ asset.code }}</div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3">{{ asset.assigned_to }}</td>
              <td class="px-4 py-3">{{ asset.department }}</td>
              <td class="max-w-48 truncate px-4 py-3 text-muted">{{ assetSpecs(asset) }}</td>
              <td class="px-4 py-3">{{ asset.condition }}</td>
              <td class="px-4 py-3">{{ companyBrand(asset.company).label }}</td>
              <td class="px-4 py-3 font-mono text-xs">{{ asset.barcode || asset.code }}</td>
              <td class="px-4 py-3 text-right" @click.stop>
                <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="hardwareAssetPath(asset, 'preview')" />
                <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" :to="hardwareAssetPath(asset, 'manage')" />
                <UButton icon="i-lucide-barcode" color="neutral" variant="ghost" size="sm" @click="barcodeAsset = asset; barcode = asset.barcode || asset.code" />
                <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" @click="remove(asset)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal :open="!!editing" title="Perbarui hardware" @update:open="value => { if (!value) editing = null }">
      <template #body>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
          <UFormField label="Pemegang" required><LarkUserSelect v-model="form.assigned_to" placeholder="Pilih pemegang dari Lark" /></UFormField>
          <UFormField label="Divisi"><CreatableSelect v-model="form.department" :options="departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable /></UFormField>
          <UFormField label="Lokasi"><CreatableSelect v-model="form.location" :options="locationItems(form.location)" storage-key="asset-locations" placeholder="Pilih atau tambah lokasi" :clearable="false" /></UFormField>
          <UFormField label="Kondisi"><CreatableSelect v-model="form.condition" :options="conditions" storage-key="asset-conditions" placeholder="Pilih atau tambah kondisi" :clearable="false" /></UFormField>
          <UFormField label="Prosesor"><CreatableSelect v-model="form.processor" :options="processorOptions" storage-key="asset-processors" migrate-to="asset-processor-types" placeholder="Pilih atau tambah prosesor" deletable /></UFormField>
          <UFormField label="Tipe Prosesor"><SpecTypeInput v-model="form.processor_type" storage-key="asset-processor-types" placeholder="cth. Intel(R) Core(TM) Ultra 7 355" empty-label="Ketik tipe prosesor baru" /></UFormField>
          <UFormField label="RAM"><CreatableSelect v-model="form.ram" :options="ramOptions" storage-key="asset-rams" placeholder="Pilih atau tambah RAM" /></UFormField>
          <UFormField label="GPU"><CreatableSelect v-model="form.gpu" :options="gpuOptions" storage-key="asset-gpus" migrate-to="asset-gpu-types" placeholder="Pilih atau tambah GPU" deletable /></UFormField>
          <UFormField label="Tipe GPU"><SpecTypeInput v-model="form.gpu_type" storage-key="asset-gpu-types" placeholder="cth. NVIDIA GeForce RTX 4050" empty-label="Ketik tipe GPU baru" /></UFormField>
          <UFormField label="Storage" class="sm:col-span-2"><CreatableSelect v-model="form.storage" :options="storageOptions" storage-key="asset-storages" placeholder="Pilih atau tambah storage" deletable /></UFormField>
          <UFormField label="Barcode" class="sm:col-span-2"><UInput v-model="form.barcode" class="w-full font-mono" /></UFormField>
          <div class="flex justify-end gap-2 sm:col-span-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="editing = null" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>

    <UModal :open="!!barcodeAsset" title="Perbarui barcode" @update:open="value => { if (!value) barcodeAsset = null }">
      <template #body>
        <form class="space-y-4" @submit.prevent="saveBarcode">
          <UFormField label="Barcode baru" required><UInput v-model="barcode" class="w-full font-mono" /></UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="barcodeAsset = null" />
            <UButton type="submit" label="Simpan barcode" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
