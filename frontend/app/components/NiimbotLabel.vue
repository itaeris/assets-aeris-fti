<script setup lang="ts">
import { barcodeSvg } from '~/utils/barcode'

import { companyBrand, trimmedBrandLogo } from '~/utils/companyBrand'

const props = defineProps<{
  qr: string
  code: string
  company?: string | null
}>()

const brand = computed(() => companyBrand(props.company))
const logoSrc = ref<string>(brand.value.logo)

watch(() => props.company, async () => {
  logoSrc.value = brand.value.logo
  try {
    logoSrc.value = await trimmedBrandLogo(props.company)
  } catch {
    logoSrc.value = brand.value.logo
  }
}, { immediate: true })
</script>

<template>
  <div class="niimbot-label">
    <div class="niimbot-top">
      <div class="niimbot-qr">
        <img v-if="qr" :src="qr" alt="QR">
      </div>
      <div class="niimbot-brand">
        <p>ASSET OF</p>
        <img :src="logoSrc" :alt="brand.label">
      </div>
    </div>
    <div class="niimbot-barcode" v-html="barcodeSvg(code)" />
    <p class="niimbot-code">{{ code }}</p>
  </div>
</template>

<style>
.niimbot-label {
  box-sizing: border-box;
  display: flex;
  width: 50mm;
  height: 30mm;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
  border: 0.2mm solid #e7e5e4;
  background: #fff;
  padding: 1.2mm 1.4mm 1mm;
  color: #111;
}

.niimbot-top {
  display: flex;
  align-items: center;
  gap: 1.4mm;
  min-height: 0;
}

.niimbot-qr {
  width: 15mm;
  height: 15mm;
  flex: none;
}

.niimbot-qr img {
  display: block;
  width: 15mm;
  height: 15mm;
  image-rendering: pixelated;
}

.niimbot-brand {
  min-width: 0;
  flex: 1;
  text-align: center;
}

.niimbot-brand p {
  margin: 0;
  font-size: 2.1mm;
  font-weight: 800;
  letter-spacing: 0.12em;
  color: #1e3a5f;
}

.niimbot-brand img {
  display: block;
  width: 22mm;
  height: 11mm;
  margin: 0.4mm auto 0;
  object-fit: contain;
}

.niimbot-barcode {
  height: 5.4mm;
}

.niimbot-barcode svg {
  display: block;
  width: 100%;
  height: 5.4mm;
}

.niimbot-code {
  margin: 0.3mm 0 0;
  text-align: center;
  font-family: ui-monospace, monospace;
  font-size: 1.9mm;
  font-weight: 800;
  letter-spacing: 0.02em;
}
</style>
