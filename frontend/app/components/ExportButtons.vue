<script setup lang="ts">
import type { ExportMenu } from '~/composables/useExport'

const props = defineProps<{
  menu: ExportMenu
  query?: Record<string, string | undefined>
}>()

const { exporting, download } = useExport()
</script>

<template>
  <div class="flex flex-wrap gap-2">
    <UButton
      color="neutral"
      variant="outline"
      icon="i-lucide-download"
      label="CSV"
      :loading="exporting === 'csv'"
      :disabled="!!exporting"
      @click="download(props.menu, 'csv', props.query)"
    />
    <UButton
      color="neutral"
      variant="outline"
      icon="i-lucide-file-spreadsheet"
      label="Excel"
      :loading="exporting === 'xlsx'"
      :disabled="!!exporting"
      @click="download(props.menu, 'xlsx', props.query)"
    />
  </div>
</template>
