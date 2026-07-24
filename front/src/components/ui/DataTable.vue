<template>
  <q-table
    flat
    bordered
    :rows="rows"
    :columns="columns"
    row-key="id"
    :loading="loading"
    v-model:pagination="pagination"
    @request="onRequest"
    binary-state-sort
  />
</template>

<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  rows: { type: Array, default: () => [] },
  columns: { type: Array, required: true },
  loading: Boolean,
  total: { type: Number, default: 0 },
})

const emit = defineEmits(['request'])

const pagination = ref({
  sortBy: 'id',
  descending: true,
  page: 1,
  rowsPerPage: 15,
  rowsNumber: props.total,
})

watch(
  () => props.total,
  (n) => {
    pagination.value.rowsNumber = n
  },
)

function onRequest(req) {
  const { page, rowsPerPage, sortBy, descending } = req.pagination
  pagination.value.page = page
  pagination.value.rowsPerPage = rowsPerPage
  pagination.value.sortBy = sortBy
  pagination.value.descending = descending
  emit('request', { page, rowsPerPage, sortBy, descending })
}
</script>
