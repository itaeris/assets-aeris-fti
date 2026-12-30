<script setup lang="ts">
defineProps<{
  qr: string
  code: string
  company?: string | null
}>()
</script>

<template>
  <div class="mt-4 flex justify-center rounded-2xl bg-muted p-4 sm:p-6">
    <div class="niimbot-preview">
      <NiimbotLabel :qr="qr" :code="code" :company="company" />
    </div>
  </div>
</template>

<style>
.niimbot-preview {
  width: 50mm;
  height: 30mm;
}

@media (min-width: 640px) {
  .niimbot-preview {
    width: 75mm;
    height: 45mm;
  }

  .niimbot-preview .niimbot-label {
    transform: scale(1.5);
    transform-origin: top left;
  }
}
</style>
