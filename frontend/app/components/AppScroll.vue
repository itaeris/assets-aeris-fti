<script setup lang="ts">
defineProps<{
  class?: string
}>()
</script>

<template>
  <div class="app-scroll" :class="$props.class">
    <slot />
  </div>
</template>

<style scoped>
.app-scroll {
  overflow: auto;
  scrollbar-width: thin;
  scrollbar-color: color-mix(in oklab, var(--ui-text-dimmed) 75%, transparent) transparent;
}

.app-scroll::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.app-scroll::-webkit-scrollbar-track {
  background: transparent;
}

.app-scroll::-webkit-scrollbar-thumb {
  background: color-mix(in oklab, var(--ui-text-dimmed) 75%, transparent);
  border-radius: 999px;
}

.app-scroll::-webkit-scrollbar-thumb:hover {
  background: color-mix(in oklab, var(--ui-text-muted) 90%, transparent);
}
</style>
