<template>
  <div class="space-y-4 sm:space-y-6">
    <div class="space-y-2">
      <USkeleton class="h-3 w-36" />
      <USkeleton class="h-8 w-56" />
      <USkeleton class="h-4 w-full max-w-xl" />
    </div>
    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <USkeleton class="h-4 w-28" />
        <div class="flex flex-1 flex-wrap gap-2 sm:justify-end">
          <USkeleton class="h-9 w-full sm:w-64" />
          <USkeleton class="h-9 w-40" />
          <USkeleton class="h-9 w-36" />
        </div>
      </div>
      <div class="divide-y divide-default">
        <div v-for="n in 8" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <USkeleton class="size-8 shrink-0 rounded-lg" />
          <div class="min-w-0 flex-1 space-y-1.5">
            <USkeleton class="h-3.5 w-44 max-w-full" />
            <USkeleton class="h-3 w-28" />
          </div>
          <USkeleton class="hidden h-3 w-24 sm:block" />
          <USkeleton class="hidden h-3 w-20 md:block" />
          <USkeleton class="h-5 w-16 rounded-full" />
        </div>
      </div>
    </UCard>
  </div>
</template>
