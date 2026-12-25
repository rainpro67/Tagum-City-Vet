<template>
  <q-page class="heat-map-page" :style-fn="fill">
    <HeatMapView
      v-model:program="program"
      v-model:period="period"
      :data="data"
      :loading="loading"
      :error="error"
      :focus-incident-id="ui.focusIncidentId"
    />
  </q-page>
</template>

<script setup>
import { inject, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import HeatMapView from '@/components/heatmap/HeatMapView.vue'
import { heatmapApi } from '@/services/vrmsService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()
// Shrink the sidebar while the heat map is open, then give it back
const nav = inject('vrmsNav', null)
onMounted(() => nav?.autoMini(true))
onBeforeUnmount(() => nav?.autoMini(false))
const program = ref('all')
const period = ref(ui.focusIncidentId ? 'all' : '7')
const loading = ref(true)
const data = ref(null)
const error = ref('')
let latest = 0

const fill = (offset) => ({ height: `calc(100vh - ${offset}px)` })
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

function range () {
  if (period.value === 'all') return {}
  const to = new Date()
  const from = new Date()
  if (period.value === 'month') from.setDate(1)
  else from.setDate(from.getDate() - (Number(period.value) - 1))
  return { from: iso(from), to: iso(to) }
}

async function loadHeatmap () {
  const id = ++latest
  loading.value = true
  error.value = ''
  try {
    const result = await heatmapApi.get({ program: program.value, ...range() })
    if (id === latest) data.value = result
  } catch (requestError) {
    if (requestError.response?.status === 401) {
      auth.clearSession()
      await router.replace('/login')
      return
    }
    if (id === latest) {
      data.value = null
      error.value = requestError.message || 'Unable to load the heat map.'
    }
  } finally {
    if (id === latest) loading.value = false
  }
}

watch([program, period], loadHeatmap)
onMounted(loadHeatmap)
</script>

<style scoped>
.heat-map-page{position:relative;min-width:0;min-height:0!important;overflow:hidden}
</style>

<style>
/* Not scoped: removes the layout's padding around the map, only while this page is shown */
.ct.ct-dashboard:has(.heat-map-page){height:var(--vrms-vh,100vh);min-height:0;padding:0;overflow:hidden}
</style>