<script setup lang="ts">
const { createAsset } = useInventory()
const ready = ref(false)

useSeoMeta({
  title: 'Data Aset · AsetIT',
  description: 'Daftar inventaris perangkat keras kantor'
})
</script>

<template>
  <ListPageSkeleton v-if="!ready" />

  <div v-show="ready" class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Data Aset</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Data Aset</h1>
        <p class="mt-1 text-sm text-muted">Kelola inventaris perangkat keras. Data awal diisi seeder contoh.</p>
      </div>
      <UButton icon="i-lucide-plus" label="Tambah Aset" @click="createAsset" />
    </div>

    <AssetTable @loaded="ready = true" />
  </div>
</template>
