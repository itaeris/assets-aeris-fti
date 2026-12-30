<script setup lang="ts">
import type { LarkUser } from '~/composables/useLarkUsers'

const model = defineModel<string>({ default: '' })

const props = withDefaults(defineProps<{
  placeholder?: string
  clearable?: boolean
}>(), {
  placeholder: 'Pilih user Lark',
  clearable: false
})

const emit = defineEmits<{
  select: [user: LarkUser]
}>()

const { users, status, load } = useLarkUsers()

onMounted(() => {
  load()
})

const items = computed(() => {
  const rows = users.value.map(user => ({
    label: user.name,
    description: user.email,
    value: user.open_id
  }))

  if (model.value && !users.value.some(user => user.name === model.value)) {
    rows.unshift({
      label: model.value,
      description: 'Nama saat ini',
      value: `current:${model.value}`
    })
  }

  return rows
})

const selected = computed({
  get() {
    const match = users.value.find(user => user.name === model.value)
    if (match) return match.open_id
    return model.value ? `current:${model.value}` : undefined
  },
  set(value: string | undefined) {
    if (!value) {
      model.value = ''
      return
    }

    if (value.startsWith('current:')) {
      model.value = value.slice('current:'.length)
      return
    }

    const user = users.value.find(item => item.open_id === value)
    if (!user) return
    model.value = user.name
    emit('select', user)
  }
})
</script>

<template>
  <UInput
    v-if="status === 'error' || (status === 'ready' && !users.length)"
    v-model="model"
    class="w-full"
    :placeholder="placeholder"
  />
  <USelectMenu
    v-else
    v-model="selected"
    :items="items"
    value-key="value"
    :placeholder="status === 'pending' || status === 'idle' ? 'Memuat user...' : placeholder"
    :loading="status === 'pending' || status === 'idle'"
    :clear="clearable || undefined"
    :search-input="{ placeholder: 'Cari nama atau email' }"
    class="w-full"
  />
</template>
