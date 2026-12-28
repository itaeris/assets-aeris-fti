<script setup lang="ts">
const { open, title, description, confirmLabel, accept, cancel } = useConfirmDelete()
</script>

<template>
  <UModal
    :open="open"
    :title="title"
    @update:open="value => { if (!value) cancel() }"
  >
    <template #body>
      <p class="text-sm text-muted">{{ description }}</p>
    </template>
    <template #footer>
      <div class="flex w-full justify-end gap-2">
        <UButton color="neutral" variant="outline" label="Batal" @click="cancel" />
        <UButton color="error" :label="confirmLabel" @click="accept" />
      </div>
    </template>
  </UModal>
</template>
