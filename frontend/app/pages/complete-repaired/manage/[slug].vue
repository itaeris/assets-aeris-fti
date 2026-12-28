<script setup lang="ts">
import type { Repair } from '~/types/operations'
import { completeRepairedIdFromSlug, completeRepairedPath } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const saving = ref(false)
const formError = ref('')
const form = reactive({
  vendor: '',
  started_on: '',
  estimated_done_on: '',
  completed_on: '',
  paid_on: '',
  cost: '' as number | string,
  notes: ''
})

const { data: repair, status, error } = useApiFetch<Repair>(
  () => `${config.public.apiBase}/repairs/${encodeURIComponent(completeRepairedIdFromSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

watch(repair, async (value) => {
  if (!value) return
  const prettyPath = completeRepairedPath(value, 'manage')
  if (decodeURIComponent(route.path) !== decodeURIComponent(prettyPath)) {
    await navigateTo(prettyPath, { replace: true })
    return
  }

  Object.assign(form, {
    vendor: value.vendor,
    started_on: value.started_on,
    estimated_done_on: value.estimated_done_on ?? '',
    completed_on: value.completed_on ?? '',
    paid_on: value.paid_on ?? '',
    cost: value.cost,
    notes: value.notes ?? ''
  })
}, { immediate: true })

async function save() {
  if (!repair.value) return
  if (!form.notes.trim()) {
    formError.value = 'Catatan kerusakan wajib diisi.'
    return
  }

  saving.value = true
  formError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/repairs/${repair.value.id}`, {
      method: 'PUT',
      body: {
        vendor: form.vendor,
        started_on: form.started_on,
        estimated_done_on: form.estimated_done_on || null,
        completed_on: form.completed_on,
        paid_on: form.paid_on || null,
        cost: Number(String(form.cost).replace(/\D/g, '')) || 0,
        notes: form.notes.trim()
      }
    })
    bump()
    toast.add({ title: 'Arsip perbaikan diperbarui', color: 'success' })
    await navigateTo(completeRepairedPath(repair.value, 'preview'))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    formError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan' : 'Gagal menyimpan arsip'
  } finally {
    saving.value = false
  }
}

useSeoMeta({ title: () => repair.value ? `Edit ${repair.value.asset.name} · Space Asset` : 'Edit arsip perbaikan · Space Asset' })
</script>

<template>
  <div v-if="!repair && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-48" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 6" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !repair" color="error" title="Arsip tidak ditemukan" description="Data perbaikan ini tidak ada atau belum selesai." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Complete Repaired / Edit</p>
        <CopyHeading :value="repair.asset.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ repair.asset.code }}</p>
      </div>
      <UButton :to="completeRepairedPath(repair, 'preview')" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
    </div>

    <UCard>
      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
        <UFormField label="Vendor" required>
          <UInput v-model="form.vendor" class="w-full" />
        </UFormField>
        <UFormField label="Tanggal mulai">
          <AppDatePicker v-model="form.started_on" />
        </UFormField>
        <UFormField label="Perkiraan selesai">
          <AppDatePicker v-model="form.estimated_done_on" clearable />
        </UFormField>
        <UFormField label="Tanggal selesai" required>
          <AppDatePicker v-model="form.completed_on" />
        </UFormField>
        <UFormField label="Tanggal bayar">
          <AppDatePicker v-model="form.paid_on" clearable />
        </UFormField>
        <UFormField label="Total biaya">
          <MoneyInput v-model="form.cost" placeholder="Ketik biaya" :disabled="repair.warranty_covered" />
        </UFormField>
        <UFormField label="Catatan kerusakan" required class="sm:col-span-2">
          <UTextarea v-model="form.notes" :rows="3" class="w-full" placeholder="Jelaskan kerusakan perangkat" />
        </UFormField>
        <p v-if="formError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error sm:col-span-2">{{ formError }}</p>
        <div class="flex justify-end gap-2 sm:col-span-2">
          <UButton :to="completeRepairedPath(repair, 'preview')" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>
  </div>
</template>
