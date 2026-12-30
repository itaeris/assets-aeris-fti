<script setup lang="ts">
import { settingsListKey } from '~/composables/useAppSettings'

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

const { list, addOption, removeOption } = useAppSettings()

const group = computed(() => settingsListKey(props.storageKey))

onMounted(() => {
  migrateLeftovers()
})

function readList(key: string) {
  try {
    const saved = JSON.parse(localStorage.getItem(key) || '[]')
    return Array.isArray(saved) ? saved.filter(item => typeof item === 'string' && item.trim()) : []
  } catch {
    return []
  }
}

async function migrateLeftovers() {
  if (!import.meta.client || !group.value) return
  const custom = readList(props.storageKey)
  const leftovers = custom.filter(item => !props.options.includes(item))

  if (props.migrateTo) {
    const target = settingsListKey(props.migrateTo)
    if (target) {
      for (const item of leftovers) await remember(item, target)
    }
  } else {
    for (const item of leftovers) await remember(item)
  }

  localStorage.removeItem(props.storageKey)
  localStorage.removeItem(`${props.storageKey}-hidden`)
}

const selected = computed({
  get: () => model.value || undefined,
  set: (value: string | undefined) => {
    model.value = value ?? ''
  }
})

const items = computed(() => {
  const values = [...(group.value ? list(group.value, props.options) : props.options)]
  if (model.value && !values.includes(model.value)) values.unshift(model.value)
  return values
})

async function remember(value: string, target = group.value) {
  if (!value || !target) return
  if (list(target, []).includes(value)) return
  try {
    await addOption(target, value)
  } catch {
    // The typed value can still be used on the current form.
  }
}

async function onCreate(item: string) {
  const value = item.trim()
  if (!value) return
  await remember(value)
  model.value = value
}

async function removeItem(item: string, event: Event) {
  event.preventDefault()
  event.stopPropagation()
  if (!group.value) return
  try {
    await removeOption(group.value, item)
    if (model.value === item) model.value = ''
  } catch {
    // Keep the option if the server rejects the delete.
  }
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
