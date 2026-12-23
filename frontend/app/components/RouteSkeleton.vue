<script setup lang="ts">
const props = defineProps<{ path: string }>()

const kind = computed(() => {
  if (props.path === '/') return 'dashboard'
  if (props.path === '/subscriptions') return 'subscriptions'
  if (props.path.startsWith('/subscriptions/')) return 'detail'
  if (props.path === '/laporan') return 'report'
  if (props.path === '/pengaturan') return 'settings'
  if (props.path.startsWith('/asets/')) return 'detail'
  return 'list'
})
</script>

<template>
  <DashboardSkeleton v-if="kind === 'dashboard'" />
  <ListPageSkeleton v-else-if="kind === 'list'" />

  <div v-else-if="kind === 'subscriptions'" class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div class="space-y-2">
        <USkeleton class="h-3 w-40" />
        <USkeleton class="h-8 w-64" />
        <USkeleton class="h-4 w-full max-w-lg" />
      </div>
      <USkeleton class="h-9 w-40 rounded-md" />
    </div>
    <div class="grid grid-cols-2 gap-3">
      <UCard v-for="n in 2" :key="n">
        <USkeleton class="h-3 w-24" />
        <USkeleton class="mt-3 h-8 w-32" />
      </UCard>
    </div>
    <div class="flex gap-4 border-b border-default pb-2">
      <USkeleton v-for="n in 6" :key="n" class="h-4 w-24" />
    </div>
    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="divide-y divide-default">
        <div v-for="n in 6" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <div class="min-w-0 flex-1 space-y-1.5">
            <USkeleton class="h-3.5 w-44" />
            <USkeleton class="h-3 w-28" />
          </div>
          <USkeleton class="hidden h-3 w-24 sm:block" />
          <USkeleton class="h-5 w-14 rounded-full" />
        </div>
      </div>
    </UCard>
  </div>

  <div v-else-if="kind === 'report'" class="space-y-4">
    <div class="space-y-2">
      <USkeleton class="h-3 w-32" />
      <USkeleton class="h-8 w-40" />
      <USkeleton class="h-4 w-full max-w-lg" />
    </div>
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
      <UCard v-for="n in 4" :key="n">
        <USkeleton class="h-3 w-24" />
        <USkeleton class="mt-3 h-8 w-20" />
      </UCard>
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
      <UCard v-for="n in 2" :key="n">
        <USkeleton class="h-4 w-40" />
        <div class="mt-4 space-y-3">
          <USkeleton v-for="row in 5" :key="row" class="h-8 w-full" />
        </div>
      </UCard>
    </div>
  </div>

  <div v-else-if="kind === 'settings'" class="max-w-xl space-y-4">
    <div class="space-y-2">
      <USkeleton class="h-3 w-36" />
      <USkeleton class="h-8 w-40" />
    </div>
    <UCard>
      <div class="space-y-4">
        <div v-for="n in 4" :key="n" class="flex items-center justify-between gap-4">
          <USkeleton class="h-4 w-24" />
          <USkeleton class="h-4 w-40" />
        </div>
      </div>
    </UCard>
  </div>

  <div v-else class="space-y-6">
    <USkeleton class="h-3 w-40" />
    <div class="flex items-start justify-between gap-4">
      <div class="space-y-2">
        <USkeleton class="h-8 w-72 max-w-full" />
        <USkeleton class="h-4 w-48" />
      </div>
      <USkeleton class="h-9 w-28 rounded-md" />
    </div>
    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_16rem]">
      <UCard>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div v-for="n in 8" :key="n" class="space-y-1.5">
            <USkeleton class="h-3 w-16" />
            <USkeleton class="h-4 w-32" />
          </div>
        </div>
      </UCard>
      <UCard>
        <USkeleton class="mx-auto size-40 rounded-lg" />
      </UCard>
    </div>
  </div>
</template>
