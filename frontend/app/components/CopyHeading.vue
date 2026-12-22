<script setup lang="ts">
const props = defineProps<{
  value: string
  label?: string
}>()

const toast = useToast()
const copied = ref(false)

async function writeClipboard(text: string) {
  if (navigator.clipboard?.writeText) {
    try {
      await navigator.clipboard.writeText(text)
      return
    } catch {
      // Fall back when the Clipboard API is blocked.
    }
  }

  const input = document.createElement('textarea')
  input.value = text
  input.setAttribute('readonly', '')
  input.style.position = 'fixed'
  input.style.left = '-9999px'
  document.body.appendChild(input)
  input.select()
  const copiedText = document.execCommand('copy')
  document.body.removeChild(input)
  if (!copiedText) throw new Error('copy failed')
}

async function copyValue() {
  if (!props.value) return

  try {
    await writeClipboard(props.value)
    copied.value = true
    toast.add({ title: `${props.label || 'Judul'} disalin`, color: 'success' })
    window.setTimeout(() => {
      copied.value = false
    }, 1200)
  } catch {
    toast.add({ title: 'Gagal menyalin', color: 'error' })
  }
}
</script>

<template>
  <div class="group mt-1 flex items-center gap-2">
    <h1 class="text-2xl font-bold tracking-tight">{{ value }}</h1>
    <button
      type="button"
      class="rounded-md p-1 text-dimmed opacity-0 transition hover:text-highlighted focus-visible:opacity-100 group-hover:opacity-100 group-focus-within:opacity-100"
      :aria-label="copied ? 'Judul disalin' : 'Salin judul'"
      @click="copyValue"
    >
      <UIcon :name="copied ? 'i-lucide-check' : 'i-lucide-copy'" class="size-4" />
    </button>
  </div>
</template>
