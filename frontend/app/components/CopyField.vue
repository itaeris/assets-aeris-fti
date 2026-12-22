<script setup lang="ts">
const props = withDefaults(defineProps<{
  label: string
  value?: string | number | null
  mono?: boolean
  wide?: boolean
}>(), {
  value: '',
  mono: false,
  wide: false
})

const toast = useToast()
const copied = ref(false)

const display = computed(() => {
  if (props.value === null || props.value === undefined || props.value === '') return '-'
  return String(props.value)
})

const canCopy = computed(() => display.value !== '-')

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
  if (!canCopy.value) return

  try {
    await writeClipboard(display.value)
    copied.value = true
    toast.add({ title: `${props.label} disalin`, color: 'success' })
    window.setTimeout(() => {
      copied.value = false
    }, 1200)
  } catch {
    toast.add({ title: 'Gagal menyalin', color: 'error' })
  }
}
</script>

<template>
  <div class="group relative" :class="wide ? 'sm:col-span-2' : ''">
    <dt class="text-xs text-dimmed">{{ label }}</dt>
    <dd class="flex items-start gap-1.5 font-medium" :class="mono ? 'font-mono' : ''">
      <span class="min-w-0 break-all">
        <slot>{{ display }}</slot>
      </span>
      <button
        v-if="canCopy"
        type="button"
        class="mt-0.5 shrink-0 rounded-md p-0.5 text-dimmed opacity-0 transition hover:text-highlighted focus-visible:opacity-100 group-hover:opacity-100 group-focus-within:opacity-100 print:hidden"
        :aria-label="copied ? `${label} disalin` : `Salin ${label}`"
        @click="copyValue"
      >
        <UIcon :name="copied ? 'i-lucide-check' : 'i-lucide-copy'" class="size-3.5" />
      </button>
    </dd>
  </div>
</template>
