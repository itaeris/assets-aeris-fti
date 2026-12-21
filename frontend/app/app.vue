<script setup lang="ts">
import { id } from '@nuxt/ui/locale'

useHead({
  htmlAttrs: { lang: 'id' },
  titleTemplate: (title) => title ? `${title}` : 'Space Asset · Manajemen Aset IT Hardware'
})
</script>

<template>
  <UApp :locale="id">
    <NuxtLayout>
      <NuxtPage />
    </NuxtLayout>
  </UApp>
</template>
