<template>
  <q-page class="vrms-page">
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

    <div v-if="loading" class="row justify-center q-py-xl">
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
import BarangayHeatMap from '@/components/BarangayHeatMap.vue'
import { heatmapApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
const program = ref('all')
const loading = ref(true)
const data = ref(null)

async function loadHeatmap() {
  loading.value = true
  try {
    data.value = await heatmapApi.get({ program: program.value })
  } finally {
    loading.value = false
  }
}

watch(program, loadHeatmap)
onMounted(loadHeatmap)
</script>
