<script setup lang="ts">
const props = withDefaults(defineProps<{
  path?: string | null
  alt?: string
  fit?: 'cover' | 'contain'
}>(), {
  fit: 'cover'
})

const { loadImage } = useMedia()
const src = ref('/placeholder.png')

watch(() => props.path, async (path) => {
  if (!path) {
    src.value = '/placeholder.png'
    return
  }

  try {
    src.value = await loadImage(path)
  } catch {
    src.value = '/placeholder.png'
  }
}, { immediate: true })
</script>

<template>
  <img :src="src" :alt="alt || 'Gambar aset'" class="h-full w-full" :class="fit === 'contain' ? 'object-contain' : 'object-cover'">
</template>
