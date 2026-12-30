<script setup lang="ts">
import { formatPrintDateTime } from '~/utils/format'

defineProps<{
  logs?: { id: number, printed_at: string, printed_by: string | null }[]
}>()
</script>

<template>
  <div class="mt-4 border-t border-default pt-4">
    <p class="text-xs text-dimmed">Log cetak</p>
    <p v-if="!logs?.length" class="mt-2 text-sm text-muted">Belum pernah dicetak.</p>
    <ul v-else class="mt-2 max-h-44 space-y-2 overflow-y-auto">
      <li v-for="log in logs" :key="log.id" class="rounded-xl bg-muted px-3 py-2">
        <p class="text-sm font-medium">{{ formatPrintDateTime(log.printed_at) }}</p>
        <p v-if="log.printed_by" class="text-xs text-muted">{{ log.printed_by }}</p>
      </li>
    </ul>
  </div>
</template>
