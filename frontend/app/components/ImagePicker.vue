<script setup lang="ts">
import type { MediaImage } from '~/types/media'

const files = defineModel<File[]>('files', { default: () => [] })
const removed = defineModel<MediaImage[]>('removed', { default: () => [] })

const props = withDefaults(defineProps<{
  images?: MediaImage[] | null
  compact?: boolean
}>(), {
  compact: false
})

const previews = ref<{ name: string, url: string }[]>([])

const visibleImages = computed(() => (props.images ?? []).filter(image => !removed.value.some(item => item.id === image.id)))

watch(files, (value) => {
  previews.value.forEach(item => URL.revokeObjectURL(item.url))
  previews.value = value.map(file => ({ name: file.name, url: URL.createObjectURL(file) }))
}, { immediate: true })

onBeforeUnmount(() => {
  previews.value.forEach(item => URL.revokeObjectURL(item.url))
})

function onPick(event: Event) {
  const input = event.target as HTMLInputElement
  const picked = Array.from(input.files ?? [])
  files.value = [...files.value, ...picked]
  input.value = ''
}

function removeExisting(image: MediaImage) {
  removed.value = [...removed.value, image]
}

function removeNew(index: number) {
  files.value = files.value.filter((_, current) => current !== index)
}

const previewOpen = ref(false)
const previewSrc = ref('')
const previewAlt = ref('')
const savedPreviewPath = ref<string | null>(null)

function openSaved(image: MediaImage) {
  savedPreviewPath.value = image.url
  previewSrc.value = ''
  previewAlt.value = image.name
  previewOpen.value = true
}

function openNew(image: { name: string, url: string }) {
  savedPreviewPath.value = null
  previewSrc.value = image.url
  previewAlt.value = image.name
  previewOpen.value = true
}
</script>

<template>
  <UFormField label="Gambar" class="col-span-full">
    <div class="space-y-3">
      <label class="flex cursor-pointer items-center justify-center rounded-xl border border-dashed border-default px-4 text-sm text-muted hover:bg-elevated" :class="compact ? 'py-3' : 'py-6'">
        <input type="file" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" @change="onPick">
        Pilih beberapa gambar
      </label>

      <div v-if="visibleImages.length || previews.length" class="flex flex-wrap gap-2">
        <div v-for="image in visibleImages" :key="`saved-${image.id}`" class="group relative size-24 overflow-hidden rounded-lg bg-muted">
          <MediaImage :path="image.url" :alt="image.name" />
          <div class="absolute inset-0 flex items-center justify-center gap-1.5 bg-black/45 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
            <button type="button" class="flex size-7 items-center justify-center rounded-full bg-white text-stone-800" aria-label="Lihat gambar" @click="openSaved(image)">
              <UIcon name="i-lucide-eye" class="size-3.5" />
            </button>
            <button type="button" class="flex size-7 items-center justify-center rounded-full bg-white text-error" aria-label="Hapus gambar" @click="removeExisting(image)">
              <UIcon name="i-lucide-trash-2" class="size-3.5" />
            </button>
          </div>
        </div>
        <div v-for="(image, index) in previews" :key="`new-${image.url}`" class="group relative size-24 overflow-hidden rounded-lg bg-muted">
          <img :src="image.url" :alt="image.name" class="h-full w-full object-cover">
          <div class="absolute inset-0 flex items-center justify-center gap-1.5 bg-black/45 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
            <button type="button" class="flex size-7 items-center justify-center rounded-full bg-white text-stone-800" aria-label="Lihat gambar" @click="openNew(image)">
              <UIcon name="i-lucide-eye" class="size-3.5" />
            </button>
            <button type="button" class="flex size-7 items-center justify-center rounded-full bg-white text-error" aria-label="Hapus gambar" @click="removeNew(index)">
              <UIcon name="i-lucide-trash-2" class="size-3.5" />
            </button>
          </div>
        </div>
      </div>

      <div v-else-if="!compact" class="size-36 overflow-hidden rounded-xl bg-muted">
        <img src="/placeholder.png" alt="Tidak ada gambar" class="h-full w-full object-cover">
      </div>
    </div>

    <UModal v-model:open="previewOpen" title="Preview gambar" :ui="{ content: 'sm:max-w-3xl' }">
      <template #body>
        <div class="flex min-h-72 items-center justify-center overflow-hidden rounded-xl bg-muted">
          <MediaImage v-if="savedPreviewPath" :path="savedPreviewPath" :alt="previewAlt" fit="contain" class="max-h-[70vh]" />
          <img v-else :src="previewSrc" :alt="previewAlt" class="max-h-[70vh] w-full object-contain">
        </div>
      </template>
    </UModal>
  </UFormField>
</template>
