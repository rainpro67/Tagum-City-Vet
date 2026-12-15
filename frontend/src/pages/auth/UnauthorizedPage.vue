<template>
  <div class="vrms-unauth-wrap">
    <div class="vrms-card vrms-unauth-card text-center">
      <q-icon name="gpp_maybe" size="56px" color="warning" class="q-mb-md" />
      <h1 class="text-h5 text-weight-bold q-ma-none q-mb-xs">
        {{ $t('auth.unauthorizedTitle') }}
      </h1>
      <p class="text-body2 vrms-muted q-mb-lg">
        {{ $t('auth.unauthorizedBody') }}
      </p>
      <div class="row justify-center q-gutter-sm">
        <q-btn
          color="primary"
          unelevated
          no-caps
          icon="dashboard"
          :label="$t('auth.goToDashboard')"
          to="/dashboard"
        />
        <q-btn
          outline
          no-caps
          color="grey-7"
          icon="logout"
          :label="$t('auth.signOut')"
          @click="handleLogout"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'

const router = useRouter()
const authStore = useAuthStore()

async function handleLogout() {
  await authStore.logout('manual')
  router.replace('/login')
}
</script>

<style scoped lang="scss">
.vrms-unauth-wrap {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px;
  background: var(--vrms-bg);
}

.vrms-unauth-card {
  width: 100%;
  max-width: 440px;
  padding: 32px 24px;
}
</style>
