<template>
  <q-breadcrumbs class="q-mb-md text-caption" active-color="primary">
    <q-breadcrumbs-el
      v-for="(c, i) in items"
      :key="i"
      :label="c.label"
      :to="c.to"
      :icon="c.icon"
    />
  </q-breadcrumbs>
</template>

<script setup>
defineProps({
  items: { type: Array, default: () => [] },
})
</script>
