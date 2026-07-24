<template>
  <VaiVerifierForm
    :intervention-id="route.params.id"
    @finished="onFinished"
  />
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router'
import VaiVerifierForm from '../components/intervention/VaiVerifierForm.vue'

const route = useRoute()
const router = useRouter()

function onFinished() {
  router.push('/demandes')
}
</script>
