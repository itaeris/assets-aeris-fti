<script setup lang="ts">
import type { Handover } from '~/types/operations'
import { formatDate } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { current } = useAppSettings()
const open = ref(false)
const form = reactive({
  asset_id: undefined as number | undefined,
  employee_name: '',
  department: 'IT',
  reason: 'Resign',
  received_on: new Date().toISOString().slice(0, 10),
  notes: ''
})
const draft = useFormDraft('handover-create-draft', form, () => open.value)

const { data, status } = useApiFetch<{
  data: Handover[]
  held: { id: number, code: string, name: string, assigned_to: string | null, department: string }[]
}>(`${apiBase}/handovers`, { lazy: true, server: false, watch: [version] })

const heldItems = computed(() => (data.value?.held ?? []).map(asset => ({
  label: `${asset.name} · ${asset.assigned_to || asset.code}`,
  value: asset.id
})))

watch(() => form.asset_id, (id) => {
  const asset = data.value?.held.find(item => item.id === id)
  if (!asset) return
  form.employee_name = asset.assigned_to || form.employee_name
  form.department = asset.department
})

async function save() {
  await send('/handovers', { method: 'POST', body: form })
  toast.add({ title: form.reason.trim().toLowerCase() === 'resign' ? 'Handover dicatat dan akun karyawan dinonaktifkan' : 'Handover dicatat', color: 'success' })
  open.value = false
  draft.clear()
}

async function toStock(row: Handover) {
  await send(`/handovers/${row.id}/stock`, { method: 'POST' })
  toast.add({ title: 'Perangkat masuk kembali ke Stock Laptop', color: 'success' })
}

async function remove(row: Handover) {
  const ok = await confirmDelete({
    title: 'Hapus handover?',
    description: `${row.employee_name} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(`/handovers/${row.id}`, { method: 'DELETE' })
}

useSeoMeta({ title: 'Handover Assets · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Handover Assets</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Handover Assets</h1>
        <p class="mt-1 text-sm text-muted">Serah terima pengembalian perangkat. Resign menonaktifkan akun dan mengembalikan aset lain milik karyawan.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons menu="handover-assets" />
        <UButton icon="i-lucide-plus" label="Catat handover" @click="() => { if (!draft.restore()) { form.department = current().default_department; form.reason = current().lists.handover_reasons[0] ?? 'Resign' } open = true }" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Karyawan</th>
              <th class="px-4 py-3.5 font-semibold">Alasan</th>
              <th class="px-4 py-3.5 font-semibold">Diterima</th>
              <th class="px-4 py-3.5 font-semibold">Status</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Belum ada handover.</td>
            </tr>
            <tr v-for="row in data?.data" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">
                <div class="font-medium">{{ row.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ row.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ row.employee_name }} · {{ row.department }}</td>
              <td class="px-4 py-3">{{ row.reason === 'resign' ? 'Resign' : row.reason === 'other' ? 'Lainnya' : row.reason }}</td>
              <td class="px-4 py-3">{{ formatDate(row.received_on) }}</td>
              <td class="px-4 py-3">
                <span v-if="row.returned_to_stock">Sudah masuk stok</span>
                <span v-else>Menunggu masuk stok</span>
                <div v-if="row.account_deactivated" class="text-xs text-dimmed">Akun dinonaktifkan</div>
              </td>
              <td class="px-4 py-3 text-right">
                <UButton v-if="!row.returned_to_stock" size="xs" label="Masukkan ke stok" @click="toStock(row)" />
                <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" @click="remove(row)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal v-model:open="open" title="Catat serah terima" :dismissible="false">
      <template #body>
        <form class="grid gap-4" @submit.prevent="save">
          <UFormField label="Perangkat" required>
            <USelect
              v-model="form.asset_id"
              :items="heldItems"
              :placeholder="heldItems.length ? 'Pilih perangkat' : 'Belum ada stok'"
              :disabled="!heldItems.length"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Karyawan" required><LarkUserSelect v-model="form.employee_name" placeholder="Pilih karyawan dari Lark" /></UFormField>
          <UFormField label="Divisi"><CreatableSelect v-model="form.department" :options="departments" storage-key="asset-departments" placeholder="Pilih atau tambah divisi" :clearable="false" deletable /></UFormField>
          <UFormField label="Alasan"><CreatableSelect v-model="form.reason" :options="handoverReasons" storage-key="handover-reasons" placeholder="Pilih atau tambah alasan" :clearable="false" /></UFormField>
          <UFormField label="Tanggal diterima"><AppDatePicker v-model="form.received_on" /></UFormField>
          <UFormField label="Catatan"><UInput v-model="form.notes" class="w-full" /></UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
