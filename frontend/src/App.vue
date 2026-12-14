<template>
  <router-view />
</template>

<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { attachUnauthorizedInterceptor } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

onMounted(() => {
  attachUnauthorizedInterceptor(() => {
    auth.clearSession()
    if (router.currentRoute.value.path !== '/login') {
      router.push('/login')
    }
  })

  if (auth.token) {
    auth.refreshProfile().catch(() => {})
  }
})
</script>
