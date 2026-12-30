<script setup lang="ts">
import type { Repair } from '~/types/operations'
import { completeRepairedIdFromSlug, completeRepairedPath, formatDate, rupiah } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()

const { data: repair, status, error } = useApiFetch<Repair>(
  () => `${config.public.apiBase}/repairs/${encodeURIComponent(completeRepairedIdFromSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

watch(repair, async (value) => {
  if (!value) return
  const prettyPath = completeRepairedPath(value, 'preview')
  if (decodeURIComponent(route.path) !== decodeURIComponent(prettyPath)) {
    await navigateTo(prettyPath, { replace: true })
  }
}, { immediate: true })

useSeoMeta({ title: () => repair.value ? `${repair.value.asset.name} · Space Asset` : 'Arsip perbaikan · Space Asset' })
</script>

<template>
  <div v-if="!repair && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-48" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 8" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !repair" color="error" title="Arsip tidak ditemukan" description="Data perbaikan ini tidak ada atau belum selesai." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Complete Repaired / Preview</p>
        <CopyHeading :value="repair.asset.name" />
        <p class="mt-1 font-mono text-sm text-dimmed">{{ repair.asset.code }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UButton to="/complete-repaired" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="completeRepairedPath(repair, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField label="Perangkat" :value="repair.asset.name" />
        <CopyField label="Kode" :value="repair.asset.code" mono />
        <CopyField label="Vendor" :value="repair.vendor" />
        <CopyField label="Garansi" :value="repair.warranty_covered ? 'Masih garansi' : 'Tidak'" />
        <CopyField label="Tanggal mulai" :value="formatDate(repair.started_on)" />
        <CopyField label="Perkiraan selesai" :value="formatDate(repair.estimated_done_on)" />
        <CopyField label="Tanggal selesai" :value="formatDate(repair.completed_on)" />
        <CopyField label="Tanggal bayar" :value="formatDate(repair.paid_on)" />
        <CopyField label="Total biaya" :value="rupiah.format(repair.cost)" />
        <CopyField label="Catatan kerusakan" :value="repair.notes" wide />
      </dl>
    </UCard>
  </div>
</template>
