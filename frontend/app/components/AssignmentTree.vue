<script setup lang="ts">
import type { AssetHolder } from '~/types/inventory'
import { formatDate } from '~/utils/format'

defineProps<{
  holders?: AssetHolder[]
}>()

function period(holder: AssetHolder) {
  const start = holder.assigned_on ? formatDate(holder.assigned_on) : null
  const end = holder.current ? 'sekarang' : (holder.returned_on ? formatDate(holder.returned_on) : null)
  if (start && end) return `${start} – ${end}`
  if (start) return start
  if (end) return end
  return null
}
</script>

<template>
  <div class="mt-4">
    <p class="text-xs text-dimmed">Urutan pemegang</p>
    <ol v-if="holders?.length" class="mt-3 space-y-0">
      <li v-for="(holder, index) in holders" :key="`${holder.order}-${holder.name}`" class="flex gap-3">
        <div class="flex w-6 flex-col items-center">
          <span
            class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
            :class="holder.current ? 'bg-primary text-inverted' : 'bg-muted text-muted'"
          >
            {{ holder.order }}
          </span>
          <span v-if="index < holders.length - 1" class="mt-1 w-px flex-1 bg-default" />
        </div>
        <div class="min-w-0 pb-4" :class="index === holders.length - 1 ? 'pb-0' : ''">
          <p class="text-sm font-semibold">Tangan ke-{{ holder.order }} · {{ holder.name }}</p>
          <p class="text-xs text-muted">
            {{ holder.department || 'Tanpa divisi' }}
            <span v-if="holder.current"> · sedang dipakai</span>
          </p>
          <p v-if="period(holder)" class="mt-0.5 text-xs text-dimmed">{{ period(holder) }}</p>
        </div>
      </li>
    </ol>
    <p v-else class="mt-2 text-sm text-muted">Belum ada riwayat pemegang.</p>
  </div>
</template>
