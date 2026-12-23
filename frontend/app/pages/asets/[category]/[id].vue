<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import { hardwareAssetPath, stockLaptopPath } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()

const { data: asset, error } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/assets/${route.params.id}`,
  { lazy: true, server: false, watch: [() => route.params.id] }
)

watch(asset, async (value) => {
  if (!value) return

  if (value.placement === 'stock') {
    await navigateTo(stockLaptopPath(value, 'preview'), { replace: true })
    return
  }

  await navigateTo(hardwareAssetPath(value, 'preview'), { replace: true })
}, { immediate: true })

useSeoMeta({ title: 'Membuka aset · Space Asset' })
</script>

<template>
  <UAlert v-if="error && !asset" color="error" title="Aset tidak ditemukan" description="ID ini tidak ada di inventaris." />
  <div v-else class="space-y-4">
    <USkeleton class="h-3 w-48" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 8" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>
</template>
