<script setup lang="ts">
defineProps<{
  chartsOnly?: boolean
}>()
</script>

<template>
  <div class="space-y-4 sm:space-y-6">
    <div v-if="!chartsOnly" class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div class="space-y-2">
        <USkeleton class="h-3 w-32" />
        <USkeleton class="h-8 w-72 max-w-full" />
        <USkeleton class="h-4 w-96 max-w-full" />
      </div>
      <USkeleton class="hidden h-9 w-72 md:block" />
    </div>

    <div v-if="!chartsOnly" class="grid grid-cols-2 gap-3 xl:grid-cols-4 sm:gap-4">
      <UCard v-for="n in 4" :key="n">
        <div class="flex items-start justify-between gap-3">
          <USkeleton class="h-4 w-24" />
          <USkeleton class="size-10 rounded-xl" />
        </div>
        <USkeleton class="mt-4 h-8 w-28" />
        <USkeleton class="mt-3 h-3 w-36" />
      </UCard>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
      <UCard class="xl:col-span-2">
        <USkeleton class="h-4 w-40" />
        <USkeleton class="mt-2 h-3 w-56" />
        <USkeleton class="mt-4 h-60 w-full sm:h-72" />
      </UCard>
      <UCard>
        <USkeleton class="h-4 w-36" />
        <USkeleton class="mx-auto mt-6 size-44 rounded-full" />
        <div class="mt-6 grid grid-cols-2 gap-2">
          <USkeleton v-for="n in 6" :key="n" class="h-3 w-full" />
        </div>
      </UCard>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
      <UCard class="xl:col-span-2">
        <USkeleton class="h-4 w-40" />
        <USkeleton class="mt-4 h-60 w-full" />
      </UCard>
      <UCard>
        <USkeleton class="h-4 w-28" />
        <USkeleton class="mt-4 h-60 w-full" />
      </UCard>
    </div>

    <div v-if="!chartsOnly" class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
      <UCard v-for="n in 3" :key="n" :class="n === 3 ? 'md:col-span-2 lg:col-span-1' : ''">
        <div class="mb-4 flex items-center gap-2">
          <USkeleton class="size-8 rounded-lg" />
          <div class="flex-1 space-y-1.5">
            <USkeleton class="h-4 w-32" />
            <USkeleton class="h-3 w-24" />
          </div>
        </div>
        <div class="space-y-3">
          <div v-for="row in 5" :key="row" class="flex items-center gap-3">
            <USkeleton class="size-8 rounded-lg" />
            <div class="flex-1 space-y-1.5">
              <USkeleton class="h-3.5 w-3/4" />
              <USkeleton class="h-3 w-1/2" />
            </div>
            <USkeleton class="h-5 w-14 rounded-full" />
          </div>
        </div>
      </UCard>
    </div>

    <UCard v-if="!chartsOnly" :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <div class="space-y-2">
          <USkeleton class="h-4 w-28" />
          <USkeleton class="h-3 w-36" />
        </div>
        <div class="flex flex-1 flex-wrap gap-2 sm:justify-end">
          <USkeleton class="h-9 w-full sm:w-56" />
          <USkeleton class="h-9 w-36" />
          <USkeleton class="h-9 w-32" />
          <USkeleton class="h-9 w-36" />
        </div>
      </div>
      <div class="divide-y divide-default">
        <div v-for="n in 8" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <USkeleton class="hidden h-3 w-16 md:block" />
          <USkeleton class="size-8 shrink-0 rounded-lg" />
          <div class="min-w-0 flex-1 space-y-1.5">
            <USkeleton class="h-3.5 w-40 max-w-full" />
            <USkeleton class="h-3 w-28" />
          </div>
          <USkeleton class="hidden h-5 w-16 rounded-full sm:block" />
          <USkeleton class="hidden h-3 w-24 lg:block" />
          <USkeleton class="h-3 w-20" />
        </div>
      </div>
    </UCard>
  </div>
</template>
