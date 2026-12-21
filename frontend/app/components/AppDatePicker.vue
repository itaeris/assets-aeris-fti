<script setup lang="ts">
import type { DateValue } from '@internationalized/date'
import { getLocalTimeZone, parseDate, today } from '@internationalized/date'

const model = defineModel<string>({ default: '' })

const props = withDefaults(defineProps<{
  placeholder?: string
  clearable?: boolean
}>(), {
  placeholder: 'Pilih tanggal'
})

const open = ref(false)

const calendarValue = computed<DateValue | undefined>({
  get() {
    if (!model.value) return undefined
    try {
      return parseDate(model.value)
    } catch {
      return undefined
    }
  },
  set(value) {
    model.value = value ? value.toString() : ''
    if (value) open.value = false
  }
})

const label = computed(() => {
  if (!model.value) return props.placeholder
  return new Date(`${model.value}T00:00:00`).toLocaleDateString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric'
  })
})

function pickToday() {
  calendarValue.value = today(getLocalTimeZone())
}

function clear() {
  model.value = ''
  open.value = false
}
</script>

<template>
  <UPopover v-model:open="open" :content="{ align: 'start', side: 'bottom', sideOffset: 6 }">
    <UButton
      type="button"
      color="neutral"
      variant="outline"
      block
      class="justify-between font-normal"
      :class="model ? 'text-highlighted' : 'text-dimmed'"
    >
      <span>{{ label }}</span>
      <UIcon name="i-lucide-calendar" class="size-4 shrink-0 text-dimmed" />
    </UButton>

    <template #content>
      <div class="p-2">
        <UCalendar
          v-model="calendarValue"
          locale="id-ID"
          :week-starts-on="1"
          :prevent-deselect="!clearable"
        />
        <div class="mt-1 flex items-center justify-between gap-2 border-t border-default px-1 pt-2">
          <UButton
            v-if="clearable"
            type="button"
            color="neutral"
            variant="ghost"
            size="xs"
            label="Hapus"
            :disabled="!model"
            @click="clear"
          />
          <span v-else />
          <UButton
            type="button"
            color="neutral"
            variant="ghost"
            size="xs"
            label="Hari ini"
            @click="pickToday"
          />
        </div>
      </div>
    </template>
  </UPopover>
</template>
