<script setup lang="ts">
const model = defineModel<string>({ default: '' })

const props = withDefaults(defineProps<{
  options: string[]
  storageKey: string
  placeholder?: string
  clearable?: boolean
  deletable?: boolean
  migrateTo?: string
}>(), {
  placeholder: 'Pilih atau tambah',
  clearable: true,
  deletable: false
})

const custom = ref<string[]>([])
const hidden = ref<string[]>([])

onMounted(() => {
  custom.value = readList(props.storageKey)
  hidden.value = readList(`${props.storageKey}-hidden`)
  migrateLeftovers()
})

function migrateLeftovers() {
  if (!props.migrateTo || !import.meta.client) return
  const leftovers = custom.value.filter(item => !props.options.includes(item))
  if (!leftovers.length) return
  const types = readList(props.migrateTo)
  for (const item of leftovers) {
    if (!types.includes(item)) types.push(item)
  }
  localStorage.setItem(props.migrateTo, JSON.stringify(types))
  custom.value = custom.value.filter(item => props.options.includes(item))
  persist()
}

function readList(key: string) {
  try {
    const saved = JSON.parse(localStorage.getItem(key) || '[]')
    return Array.isArray(saved) ? saved.filter(item => typeof item === 'string' && item.trim()) : []
  } catch {
    return []
  }
}

function persist() {
  if (!import.meta.client) return
  localStorage.setItem(props.storageKey, JSON.stringify(custom.value))
  localStorage.setItem(`${props.storageKey}-hidden`, JSON.stringify(hidden.value))
}

const selected = computed({
  get: () => model.value || undefined,
  set: (value: string | undefined) => {
    model.value = value ?? ''
  }
})

const items = computed(() => {
  const values = props.options.filter(item => !hidden.value.includes(item))
  for (const item of custom.value) {
    if (!values.includes(item) && !hidden.value.includes(item)) values.push(item)
  }
  if (model.value && !values.includes(model.value) && (!props.migrateTo || props.options.includes(model.value) || custom.value.includes(model.value))) {
    values.unshift(model.value)
  }
  return values
})

function remember(value: string) {
  if (!value) return
  if (props.migrateTo && !props.options.includes(value) && readList(props.migrateTo).includes(value)) return
  if (hidden.value.includes(value)) {
    hidden.value = hidden.value.filter(item => item !== value)
  }
  if (!props.options.includes(value) && !custom.value.includes(value)) {
    custom.value = [...custom.value, value]
  }
  persist()
}

function onCreate(item: string) {
  const value = item.trim()
  if (!value) return
  remember(value)
  model.value = value
}

function removeItem(item: string, event: Event) {
  event.preventDefault()
  event.stopPropagation()
  custom.value = custom.value.filter(value => value !== item)
  if (props.options.includes(item) && !hidden.value.includes(item)) {
    hidden.value = [...hidden.value, item]
  }
  persist()
}

watch(model, (value) => {
  if (value) remember(value)
})
</script>

<template>
  <USelectMenu
    v-model="selected"
    :items="items"
    create-item
    :clear="clearable"
    :placeholder="placeholder"
    :search-input="{ placeholder: 'Cari atau ketik nilai baru' }"
    class="w-full"
    @create="onCreate"
  >
    <template #create-item-label="{ item }">
      Tambah "{{ item }}"
    </template>
    <template v-if="deletable" #item-trailing="{ item }">
      <div class="ms-auto flex items-center gap-1">
        <UIcon v-if="model === item" name="i-lucide-check" class="size-4 text-primary" />
        <button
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
  </USelectMenu>
</template>
