<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import { partStockPath } from '~/utils/format'

defineProps<{
  parts?: Asset['assigned_parts']
  assignee?: string | null
}>()
</script>

<template>
  <UCard :ui="{ body: 'p-0 sm:p-0' }">
    <div class="border-b border-default px-4 py-3">
      <h2 class="text-base font-semibold">Part yang di-assign</h2>
      <p class="mt-1 text-sm text-muted">
        {{ assignee ? `Part yang sedang dipakai ${assignee}.` : 'Part mengikuti user yang memakai perangkat ini.' }}
      </p>
    </div>
    <div v-if="!parts?.length" class="px-4 py-8 text-center text-sm text-dimmed">
      Belum ada part yang di-assign ke user ini.
    </div>
    <div v-else class="divide-y divide-default">
      <NuxtLink
        v-for="part in parts"
        :key="part.id"
        :to="partStockPath(part, 'preview')"
        class="flex items-center gap-3 px-4 py-3 hover:bg-elevated"
      >
        <RowThumb :images="part.images" :alt="part.name" />
        <div class="min-w-0 flex-1">
          <div class="font-medium">{{ part.name }}</div>
          <div class="truncate font-mono text-xs text-dimmed">{{ part.category }} · {{ part.barcode || part.serial || part.code }}</div>
        </div>
        <UIcon name="i-lucide-chevron-right" class="size-4 text-dimmed" />
      </NuxtLink>
    </div>
  </UCard>
</template>
