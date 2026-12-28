<script setup lang="ts">
const model = defineModel<number | string>({ default: '' })
const props = withDefaults(defineProps<{
  placeholder?: string
  disabled?: boolean
  currency?: 'IDR' | 'USD'
}>(), {
  placeholder: 'Ketik harga',
  disabled: false,
  currency: 'IDR'
})
const root = ref<HTMLElement | null>(null)
const display = ref('')

function digitsOf(value: unknown) {
  return String(value ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, '')
}

function usdValueOf(value: unknown) {
  const raw = String(value ?? '').replace(/[^\d.]/g, '')
  if (!raw) return ''
  const [whole = '', ...rest] = raw.split('.')
  const decimals = rest.join('').slice(0, 2)
  const wholeDigits = whole.replace(/^0+(?=\d)/, '')
  if (raw.includes('.')) return `${wholeDigits || '0'}.${decimals}`
  return wholeDigits
}

function formatIdr(digits: string) {
  return digits ? Number(digits).toLocaleString('id-ID') : ''
}

function formatUsd(value: string) {
  if (!value) return ''
  const [whole = '0', decimals] = value.split('.')
  const formattedWhole = Number(whole || 0).toLocaleString('en-US')
  return value.includes('.') ? `${formattedWhole}.${decimals ?? ''}` : formattedWhole
}

function currentValue(value: unknown) {
  return props.currency === 'USD' ? usdValueOf(value) : digitsOf(value)
}

function formatValue(value: string) {
  return props.currency === 'USD' ? formatUsd(value) : formatIdr(value)
}

function nativeInput() {
  return root.value?.querySelector('input') ?? null
}

function caretAfterDigits(formatted: string, digitCount: number) {
  if (digitCount <= 0) return 0
  let seen = 0
  for (let i = 0; i < formatted.length; i++) {
    if (/\d/.test(formatted[i]!)) {
      seen++
      if (seen === digitCount) return i + 1
    }
  }
  return formatted.length
}

watch([() => model.value, () => props.currency], ([value]) => {
  const next = formatValue(currentValue(value))
  if (display.value !== next) display.value = next
}, { immediate: true })

function onUpdate(value: string | number) {
  const raw = String(value ?? '')
  const el = nativeInput()
  const caret = el?.selectionStart ?? raw.length
  const digitsBefore = digitsOf(raw.slice(0, caret)).length
  const next = currentValue(raw)
  model.value = next
  display.value = formatValue(next)
  nextTick(() => {
    const input = nativeInput()
    if (!input) return
    const pos = caretAfterDigits(display.value, digitsBefore)
    input.setSelectionRange(pos, pos)
  })
}
</script>

<template>
  <div ref="root">
    <UInput
      :model-value="display"
      :inputmode="currency === 'USD' ? 'decimal' : 'numeric'"
      autocomplete="off"
      :placeholder="placeholder"
      :disabled="disabled"
      class="w-full"
      @update:model-value="onUpdate"
    />
  </div>
</template>
