<script setup lang="ts">
import type { MediaImage as MediaImageItem } from '~/types/media'

const props = defineProps<{
  images?: MediaImageItem[] | null
  alt?: string
}>()

const firstImage = computed(() => props.images?.[0]?.url ?? null)
</script>

<template>
  <div class="size-10 shrink-0 overflow-hidden rounded-lg bg-muted">
    <MediaImage :path="firstImage" :alt="alt || 'Gambar'" />
  </div>
</template>
