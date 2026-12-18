<script setup lang="ts">
useHead({
  htmlAttrs: { lang: 'id' },
  titleTemplate: (title) => title ? `${title}` : 'AsetIT · Manajemen Aset IT Hardware'
})
</script>

<template>
  <UApp>
    <NuxtLayout>
      <NuxtPage />
    </NuxtLayout>
  </UApp>
</template>
