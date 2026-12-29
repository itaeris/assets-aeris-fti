<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import type { Part } from '~/types/operations'
import { hardwareAssetPath, partStockPath, stockLaptopPath } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const code = computed(() => decodeURIComponent(String(route.params.code)))
const error = ref('')

onMounted(async () => {
  const identifier = encodeURIComponent(code.value)

  try {
    const asset = await apiFetch<Asset>(`${config.public.apiBase}/hardware-assets/${identifier}`)
    await navigateTo(hardwareAssetPath(asset, 'preview'), { replace: true })
    return
  } catch {
    // Coba stok laptop atau part jika barcode ini bukan hardware terpasang.
  }

  try {
    const laptop = await apiFetch<Asset>(`${config.public.apiBase}/stock-laptops/${identifier}`)
    await navigateTo(stockLaptopPath(laptop, 'preview'), { replace: true })
    return
  } catch {
    // Lanjut ke part.
  }

  try {
    const part = await apiFetch<Part>(`${config.public.apiBase}/parts/${identifier}`)
    await navigateTo(partStockPath(part, 'preview'), { replace: true })
  } catch {
    error.value = 'Label ini tidak ditemukan.'
  }
})

useSeoMeta({ title: 'Membuka label · Space Asset' })
</script>

<template>
  <div class="p-6">
    <UAlert v-if="error" color="error" title="Label tidak ditemukan" :description="error" />
    <p v-else class="text-sm text-muted">Membuka data label {{ code }}...</p>
  </div>
</template>
