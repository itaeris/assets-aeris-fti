<script setup lang="ts">
import type { MediaImage } from '~/types/media'

const props = withDefaults(defineProps<{
  images?: MediaImage[] | null
  kind: 'assets' | 'parts'
  ownerId: number
  readonly?: boolean
}>(), {
  readonly: false
})

const toast = useToast()
const { deleteImage } = useMedia()
const { confirmDelete } = useConfirmDelete()
const previewOpen = ref(false)
const previewIndex = ref(0)
const localImages = ref<MediaImage[]>([])
const deletingId = ref<number | null>(null)

watch(() => props.images, (value) => {
  localImages.value = [...(value ?? [])]
}, { immediate: true })

const current = computed(() => localImages.value[previewIndex.value] ?? null)

function openPreview(index: number) {
  previewIndex.value = index
  previewOpen.value = true
}

function showPrev() {
  if (!localImages.value.length) return
  previewIndex.value = (previewIndex.value - 1 + localImages.value.length) % localImages.value.length
}

function showNext() {
  if (!localImages.value.length) return
  previewIndex.value = (previewIndex.value + 1) % localImages.value.length
}

async function removeImage(image: MediaImage) {
  const ok = await confirmDelete({
    title: 'Hapus gambar?',
    description: `${image.name} akan dihapus dari perangkat ini.`
  })
  if (!ok) return
  deletingId.value = image.id
  try {
    await deleteImage(props.kind, props.ownerId, image.id)
    localImages.value = localImages.value.filter(item => item.id !== image.id)
    if (previewIndex.value >= localImages.value.length) {
      previewIndex.value = Math.max(0, localImages.value.length - 1)
    }
    if (!localImages.value.length) previewOpen.value = false
    toast.add({ title: 'Gambar dihapus', color: 'success' })
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string } }).data
    toast.add({ title: data?.message || 'Gagal menghapus gambar', color: 'error' })
  } finally {
    deletingId.value = null
  }
}
</script>

<template>
  <UCard>
    <p class="text-xs text-dimmed">Gambar</p>
    <div v-if="localImages.length" class="mt-3 flex flex-wrap gap-3">
      <div
        v-for="(image, index) in localImages"
        :key="image.id"
        class="group relative size-36 overflow-hidden rounded-xl bg-muted"
      >
        <MediaImage :path="image.url" :alt="image.name" />
        <div class="absolute inset-0 flex items-center justify-center gap-2 bg-black/45 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
          <button
            type="button"
            class="flex size-8 items-center justify-center rounded-full bg-white text-stone-800"
            aria-label="Lihat gambar"
            @click="openPreview(index)"
          >
            <UIcon name="i-lucide-eye" class="size-4" />
          </button>
          <button
            v-if="!readonly"
            type="button"
            class="flex size-8 items-center justify-center rounded-full bg-white text-error"
            aria-label="Hapus gambar"
            :disabled="deletingId === image.id"
            @click="removeImage(image)"
          >
            <UIcon name="i-lucide-trash-2" class="size-4" />
          </button>
        </div>
      </div>
    </div>
    <div v-else class="mt-3 size-36 overflow-hidden rounded-xl bg-muted">
      <img src="/placeholder.png" alt="Tidak ada gambar" class="h-full w-full object-cover">
    </div>
  </UCard>

  <UModal v-model:open="previewOpen" title="Preview gambar" :ui="{ content: 'sm:max-w-3xl' }">
    <template #body>
      <div class="flex items-center gap-3">
        <UButton
          v-if="localImages.length > 1"
          color="neutral"
          variant="ghost"
          icon="i-lucide-chevron-left"
          aria-label="Gambar sebelumnya"
          @click="showPrev"
        />
        <div class="flex min-h-72 flex-1 items-center justify-center overflow-hidden rounded-xl bg-muted">
          <MediaImage v-if="current" :path="current.url" :alt="current.name" fit="contain" class="max-h-[70vh]" />
        </div>
        <UButton
          v-if="localImages.length > 1"
          color="neutral"
          variant="ghost"
          icon="i-lucide-chevron-right"
          aria-label="Gambar berikutnya"
          @click="showNext"
        />
      </div>
    </template>
  </UModal>
</template>
