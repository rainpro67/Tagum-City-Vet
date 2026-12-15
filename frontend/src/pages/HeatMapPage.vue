<template>
  <q-page class="vrms-page heat-map-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Heat Map</h1>
        <p class="vrms-sub">Tagum City barangay incidents, outreach events, and service activity.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn-toggle
          v-model="program"
          dense
          unelevated
          no-caps
          toggle-color="primary"
          color="white"
          text-color="grey-8"
          :options="[
            { label: 'All Programs', value: 'all' },
            { label: 'Vaccination', value: 'v' },
            { label: 'Livestock', value: 'l' },
            { label: 'Castration', value: 'c' },
          ]"
        />
        <q-btn outline color="primary" no-caps rounded icon="dashboard" label="Dashboard" to="/dashboard" />
      </div>
    </div>

    <p v-if="error" class="heat-map-error" role="alert">{{ error }}</p>
    <div v-else-if="loading" class="row justify-center q-py-xl heat-map-loading" role="status">
      <q-spinner color="primary" size="42px" />
    </div>

    <BarangayHeatMap
      v-else-if="data"
      :barangays="data.barangays"
      :incidents="data.incidents"
      :events="data.events"
      :focus-incident-id="ui.focusIncidentId"
    />
  </q-page>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import BarangayHeatMap from '@/components/BarangayHeatMap.vue'
import { heatmapApi } from '@/services/vrmsService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()
const program = ref('all')
const loading = ref(true)
const data = ref(null)
const error = ref('')

async function loadHeatmap() {
  loading.value = true
  error.value = ''
  try {
    data.value = await heatmapApi.get({ program: program.value })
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
}

watch(program, loadHeatmap)
onMounted(loadHeatmap)
</script>

<style scoped>
.heat-map-page{min-width:0}
.heat-map-error{margin:0 0 16px;padding:10px 14px;border:1px solid #f0c3bf;border-radius:10px;background:#fdecea;color:#8f1a13;font-size:13px}
.heat-map-loading{padding:24px;color:#66756c}
</style>
