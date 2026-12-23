<script setup lang="ts">
const file = defineModel<File | null>({ default: null })

const props = withDefaults(defineProps<{
  accept?: string
  disabled?: boolean
  compact?: boolean
  label?: string
  hint?: string
}>(), {
  accept: '.pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/png,image/jpeg,image/webp',
  disabled: false,
  compact: false,
  label: 'Drop PDF atau klik untuk upload',
  hint: 'PDF, JPG, PNG, WEBP · maks. 10 MB'
})

const emit = defineEmits<{
  pick: [file: File]
}>()

const input = ref<HTMLInputElement | null>(null)
const dragging = ref(false)
const error = ref('')

const allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']

function isAllowed(next: File) {
  if (allowed.includes(next.type)) return true
  return /\.(pdf|jpe?g|png|webp)$/i.test(next.name)
}

function setFile(next: File | null) {
  error.value = ''
  if (!next) {
    file.value = null
    return
  }
  if (!isAllowed(next)) {
    error.value = 'File harus PDF atau gambar.'
    return
  }
  if (next.size > 10 * 1024 * 1024) {
    error.value = 'Ukuran file maksimal 10 MB.'
    return
  }
  if (props.compact) {
    emit('pick', next)
    file.value = null
    return
  }
  file.value = next
  emit('pick', next)
}

function onPick(event: Event) {
  const target = event.target as HTMLInputElement
  setFile(target.files?.[0] ?? null)
  target.value = ''
}

function onDrop(event: DragEvent) {
  dragging.value = false
  if (props.disabled) return
  setFile(event.dataTransfer?.files?.[0] ?? null)
}

function clear() {
  setFile(null)
}
</script>

<template>
  <div class="space-y-1.5">
    <button
      type="button"
      class="flex w-full cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed px-4 text-center transition"
      :class="[
        compact ? 'gap-1 py-3' : 'gap-2 py-8',
        dragging ? 'border-primary bg-primary/5' : 'border-default hover:bg-elevated',
        disabled ? 'pointer-events-none opacity-60' : ''
      ]"
      :disabled="disabled"
      @click="input?.click()"
      @dragenter.prevent="dragging = true"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop="onDrop"
    >
      <input ref="input" type="file" :accept="accept" class="sr-only" :disabled="disabled" @change="onPick">
      <UIcon :name="file ? 'i-lucide-file-text' : 'i-lucide-upload'" class="text-muted" :class="compact ? 'size-4' : 'size-6'" />
      <span class="text-sm font-medium text-highlighted">{{ file?.name || label }}</span>
      <span v-if="!compact" class="text-xs text-dimmed">{{ hint }}</span>
    </button>
    <div v-if="file && !compact" class="flex justify-end">
      <UButton size="xs" color="neutral" variant="ghost" label="Hapus file" @click="clear" />
    </div>
    <p v-if="error" class="text-xs text-error">{{ error }}</p>
  </div>
</template>
