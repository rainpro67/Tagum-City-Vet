<template>
  <main class="heat-map-page">
    <header class="vrms-page-header">
      <div>
        <h1 class="vrms-h1">Heat Map</h1>
        <p class="vrms-sub">Explore service activity and incidents across Tagum City.</p>
      </div>
    </header>

    <p v-if="error" class="heat-map-error" role="alert">{{ error }}</p>
    <div v-if="loading" class="heat-map-loading" role="status">Loading heat map…</div>
    <BarangayHeatMap
      v-else
      :barangays="barangays"
      :incidents="incidents"
      :events="events"
    />
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BarangayHeatMap from '../components/BarangayHeatMap.vue'
import { dashboardApi } from '../services/vrmsService'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const auth = useAuthStore()
const barangays = ref([])
const incidents = ref([])
const events = ref([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    const summary = await dashboardApi.summary()
    barangays.value = summary.heatmap?.barangays || []
    incidents.value = summary.heatmap?.incidents || []
    events.value = summary.heatmap?.events || []
  } catch (requestError) {
    if (requestError.response?.status === 401) {
      auth.clearSession()
      await router.replace('/login')
      return
    }
    error.value = requestError.message || 'Unable to load the heat map.'
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.heat-map-page{min-width:0}
.heat-map-error{margin:0 0 16px;padding:10px 14px;border:1px solid #f0c3bf;border-radius:10px;background:#fdecea;color:#8f1a13;font-size:13px}
.heat-map-loading{padding:24px;text-align:center;color:#66756c}
</style>
