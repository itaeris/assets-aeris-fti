<script setup lang="ts">
const model = defineModel<string>({ default: '' })

const props = withDefaults(defineProps<{
  storageKey: string
  placeholder?: string
  emptyLabel?: string
}>(), {
  placeholder: 'Ketik tipe',
  emptyLabel: 'Ketik tipe baru'
})

const saved = ref<string[]>([])

onMounted(() => {
  saved.value = readList(props.storageKey)
})

function readList(key: string) {
  try {
    const stored = JSON.parse(localStorage.getItem(key) || '[]')
    return Array.isArray(stored) ? stored.filter(item => typeof item === 'string' && item.trim()) : []
  } catch {
    return []
  }
}

function persist() {
  if (!import.meta.client) return
  localStorage.setItem(props.storageKey, JSON.stringify(saved.value))
}

function remember(value: string) {
  const next = value.trim()
  if (!next || saved.value.includes(next)) return
  saved.value = [...saved.value, next]
  persist()
}

function onCreate(item: string) {
  const value = item.trim()
  if (!value) return
  remember(value)
  model.value = value
}

function onBlur() {
  remember(model.value)
}

function removeItem(item: string, event: Event) {
  event.preventDefault()
  event.stopPropagation()
  saved.value = saved.value.filter(value => value !== item)
  persist()
}

const items = computed(() => {
  const values = [...saved.value]
  if (model.value && !values.includes(model.value)) values.unshift(model.value)
  return values
})
</script>

<template>
  <UInputMenu
    v-model="model"
    mode="autocomplete"
    :items="items"
    create-item
    open-on-focus
    open-on-click
    :reset-search-term-on-blur="false"
    :placeholder="placeholder"
    class="w-full"
    @create="onCreate"
    @blur="onBlur"
  >
    <template #create-item-label="{ item }">
      Tambah "{{ item }}"
    </template>
    <template #item-trailing="{ item }">
      <div class="ms-auto flex items-center gap-1">
        <UIcon v-if="model === item" name="i-lucide-check" class="size-4 text-primary" />
        <button
          v-if="saved.includes(String(item))"
          type="button"
          class="rounded p-0.5 text-dimmed hover:text-error"
          :aria-label="`Hapus ${item}`"
          @pointerdown.stop.prevent
          @click.stop.prevent="removeItem(String(item), $event)"
        >
          <UIcon name="i-lucide-x" class="size-3.5" />
        </button>
      </div>
    </template>
    <template #empty>
      {{ emptyLabel }}
    </template>
  </UInputMenu>
</template>
