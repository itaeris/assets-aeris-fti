<script setup lang="ts">
const ready = ref(false)
onMounted(() => {
  ready.value = true
})

useSeoMeta({ title: 'Pengaturan · AsetIT' })
</script>

<template>
  <div v-if="!ready" class="max-w-xl space-y-4">
    <div class="space-y-2">
      <USkeleton class="h-3 w-36" />
      <USkeleton class="h-8 w-40" />
    </div>
    <UCard>
      <div class="space-y-4">
        <div v-for="n in 4" :key="n" class="flex items-center justify-between gap-4">
          <USkeleton class="h-4 w-24" />
          <USkeleton class="h-4 w-40" />
        </div>
      </div>
    </UCard>
  </div>

  <div v-else class="max-w-xl space-y-4">
    <div>
      <p class="text-xs text-dimmed">Beranda / Pengaturan</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Pengaturan</h1>
    </div>
    <UCard>
      <dl class="space-y-3 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-dimmed">Database</dt><dd>MySQL · asetdb</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-dimmed">Cache</dt><dd>Redis · ringkasan dashboard 10 menit</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-dimmed">API</dt><dd class="font-mono text-xs">127.0.0.1:8000/api</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-dimmed">Tampilan</dt><dd>Terang / gelap dari tombol di navbar</dd></div>
      </dl>
    </UCard>
  </div>
</template>
