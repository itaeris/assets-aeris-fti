<script setup lang="ts">
import { settingsListKey } from '~/composables/useAppSettings'

const model = defineModel<string>({ default: '' })

const props = withDefaults(defineProps<{
  storageKey: string
  placeholder?: string
  emptyLabel?: string
}>(), {
  placeholder: 'Ketik tipe',
  emptyLabel: 'Ketik tipe baru'
})

const { list, addOption, removeOption } = useAppSettings()
const group = computed(() => settingsListKey(props.storageKey))

onMounted(() => {
  migrateLeftovers()
})

function readList(key: string) {
  try {
    const stored = JSON.parse(localStorage.getItem(key) || '[]')
    return Array.isArray(stored) ? stored.filter(item => typeof item === 'string' && item.trim()) : []
  } catch {
    return []
  }
}

async function migrateLeftovers() {
  if (!import.meta.client || !group.value) return
  for (const item of readList(props.storageKey)) {
    await remember(item)
  }
  localStorage.removeItem(props.storageKey)
}

async function remember(value: string) {
  const next = value.trim()
  if (!next || !group.value || list(group.value, []).includes(next)) return
  try {
    await addOption(group.value, next)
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

function onBlur() {
  remember(model.value)
}

async function removeItem(item: string, event: Event) {
  event.preventDefault()
  event.stopPropagation()
  if (!group.value) return
  try {
    await removeOption(group.value, item)
  } catch {
    // Keep the option if the server rejects the delete.
  }
}

const items = computed(() => {
  const values = group.value ? [...list(group.value, [])] : []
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
          v-if="group && list(group, []).includes(String(item))"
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
