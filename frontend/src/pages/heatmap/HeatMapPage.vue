<template>
  <div class="vrms-page">
    <div class="vrms-page-header">
      <div class="vrms-title-bar">
        <h1 class="vrms-page-title">Tagum City Heat Map</h1>
        <p class="vrms-page-subtitle">
          Spatial distribution across all 23 barangays of Tagum City, Davao del
          Norte.
        </p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn
          v-if="authStore.can('heatmap.report')"
          color="primary"
          unelevated
          no-caps
          icon="add_alert"
          label="Report incident"
          @click="openIncidentModal('Apokon')"
        />
        <q-btn
          v-if="authStore.can('heatmap.print')"
          outline
          no-caps
          color="primary"
          icon="print"
          label="Print map"
          @click="printMap"
        />
      </div>
    </div>

    <!-- Controls Toolbar -->
    <q-card class="vrms-card q-pa-md q-mb-md no-print" flat>
      <div class="row q-col-gutter-md items-center">
        <div class="col-12 col-md-3">
          <q-select

            use-input
            v-model="program"
            outlined
            dense
            emit-value
            map-options
            label="Program layer"
            :options="programOptions"
          />
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-select

            use-input
            v-model="baseLayer"
            outlined
            dense
            emit-value
            map-options
            label="Map style"
            :options="[
              { label: 'Streets (OSM)', value: 'streets' },
              { label: 'Light Canvas', value: 'light' },
              { label: 'Satellite', value: 'satellite' },
              { label: 'Hybrid', value: 'hybrid' },
              { label: 'Plain Offline Grid', value: 'plain' }
            ]"
          />
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-btn-toggle
            v-model="viewMode"
            spread
            dense
            no-caps
            unelevated
            toggle-color="primary"
            class="vrms-card"
            :options="[
              { label: 'Barangay Heat', value: 'heat' },
              { label: 'Incident Dots', value: 'dots' }
            ]"
          />
        </div>

        <div class="col-12 col-md-3 row items-center no-wrap q-gutter-sm">
          <span class="text-caption vrms-muted text-no-wrap">
            3D Tilt ({{ tilt }}°)
          </span>
          <q-slider
            v-model="tilt"
            :min="0"
            :max="45"
            :step="5"
            color="primary"
          />
          <q-btn
            flat
            dense
            no-caps
            size="sm"
            color="primary"
            icon="upload_file"
            label="GeoJSON"
            @click="triggerGeoJsonUpload"
          />
          <input
            ref="geoFileInput"
            type="file"
            accept=".json,.geojson"
            class="hidden"
            @change="onGeoJsonPicked"
          />
        </div>
      </div>
    </q-card>

    <SkeletonCards v-if="loading" :count="1" height="520px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadHeatmap" />

    <div v-else class="row q-col-gutter-md">
      <div class="col-12 col-lg-8">
        <TagumHeatMap
          :barangays="barangays"
          :incidents="incidents"
          :program="program"
          :view-mode="viewMode"
          :base-layer="baseLayer"
          :tilt="tilt"
          :custom-geo-json="customGeoJson"
          height="560px"
          @select-barangay="selectedBarangay = $event"
        />
      </div>

      <div class="col-12 col-lg-4">
        <q-card class="vrms-card q-pa-md full-height" flat>
          <div class="row items-center justify-between q-mb-sm">
            <div class="text-subtitle1 text-weight-bold">
              Top Barangays (23 Total)
            </div>
            <q-btn
              v-if="customGeoJson"
              flat
              dense
              no-caps
              size="sm"
              color="negative"
              label="Reset GeoJSON"
              @click="customGeoJson = null"
            />
          </div>
          <q-input
            v-model="searchBrgy"
            dense
            outlined
            clearable
            placeholder="Filter barangays…"
            class="q-mb-sm"
          />
          <q-scroll-area style="height: 445px">
            <q-list separator>
              <q-item
                v-for="b in filteredBarangays"
                :key="b.name"
                clickable
                :active="selectedBarangay?.name === b.name"
                active-class="bg-green-1 text-primary"
                @click="selectedBarangay = b"
              >
                <q-item-section>
                  <q-item-label class="text-weight-medium">
                    Brgy. {{ b.name }}
                  </q-item-label>
                  <q-item-label caption>
                    Clients: {{ b.registeredClients }} · Pets:
                    {{ b.petsCount }} · Livestock: {{ b.livestockHeads }}
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-badge
                    :color="b.openIncidents > 0 ? 'negative' : 'positive'"
                    :label="
                      b.openIncidents > 0
                        ? `${b.openIncidents} open`
                        : `Index ${b.intensity}`
                    "
                  />
                </q-item-section>
              </q-item>
            </q-list>
          </q-scroll-area>
        </q-card>
      </div>
    </div>

    <AppDrawer
      :model-value="Boolean(selectedBarangay)"
      :title="selectedBarangay ? `Brgy. ${selectedBarangay.name}` : ''"
      subtitle="Tagum City Barangay Veterinary Profile"
      @update:model-value="
        v => {
          if (!v) selectedBarangay = null
        }
      "
    >
      <div v-if="selectedBarangay" class="q-gutter-md">
        <q-list bordered separator class="rounded-borders">
          <q-item>
            <q-item-section>Population</q-item-section>
            <q-item-section side class="text-weight-bold">
              {{ Number(selectedBarangay.population || 0).toLocaleString() }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Registered Clients</q-item-section>
            <q-item-section side class="text-weight-bold">
              {{ selectedBarangay.registeredClients ?? 0 }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Registered Pets</q-item-section>
            <q-item-section side class="text-weight-bold">
              {{ selectedBarangay.petsCount ?? 0 }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Livestock Heads</q-item-section>
            <q-item-section side class="text-weight-bold">
              {{ selectedBarangay.livestockHeads ?? 0 }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Castrated Pets</q-item-section>
            <q-item-section side class="text-weight-bold">
              {{ selectedBarangay.castratedCount ?? 0 }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Open Incident Reports</q-item-section>
            <q-item-section side class="text-weight-bold text-negative">
              {{ selectedBarangay.openIncidents ?? 0 }}
            </q-item-section>
          </q-item>
        </q-list>

        <div class="row q-gutter-sm">
          <q-btn
            v-if="authStore.can('heatmap.report')"
            color="primary"
            unelevated
            no-caps
            icon="add_alert"
            label="Report incident here"
            @click="openIncidentModal(selectedBarangay.name)"
          />
          <q-btn
            v-if="authStore.can('incidents.view')"
            outline
            no-caps
            color="primary"
            label="View incidents"
            :to="`/incidents?barangay=${encodeURIComponent(selectedBarangay.name)}`"
          />
        </div>
      </div>
    </AppDrawer>

    <SubmitIncidentModal
      v-model="incidentModalOpen"
      :initial-barangay="incidentBarangay"
      :saving="savingIncident"
      @submit="handleIncidentSubmit"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppDrawer from '@/components/shared/AppDrawer.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import SubmitIncidentModal from '@/components/heatmap/SubmitIncidentModal.vue'
import TagumHeatMap from '@/components/heatmap/TagumHeatMap.vue'
import { PROGRAMS } from '@/config/constants'
import { logAction } from '@/services/audit-log/logger'
import {
  fetchHeatmapData,
  submitMapIncident
} from '@/services/heatmap/heatmapService'
import { useAuthStore } from '@/stores/authStore'
import { useToast } from '@/utils/toast'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToast()

const program = ref(String(route.query.program || 'all'))
const viewMode = ref(String(route.query.view || 'heat'))
const baseLayer = ref(String(route.query.layer || 'streets'))
const tilt = ref(0)
const searchBrgy = ref('')
const loading = ref(true)
const error = ref('')
const barangays = ref([])
const incidents = ref([])
const selectedBarangay = ref(null)
const customGeoJson = ref(null)
const geoFileInput = ref(null)

const incidentModalOpen = ref(false)
const incidentBarangay = ref('Apokon')
const savingIncident = ref(false)

const programOptions = computed(() =>
  Object.values(PROGRAMS).map(p => ({ label: p.label, value: p.key }))
)

const filteredBarangays = computed(() => {
  const q = searchBrgy.value.trim().toLowerCase()
  return [...barangays.value]
    .filter(b => !q || b.name.toLowerCase().includes(q))
    .sort((a, b) => b.intensity - a.intensity)
})

async function loadHeatmap() {
  loading.value = true
  error.value = ''
  try {
    const res = await fetchHeatmapData(program.value)
    barangays.value = res?.data || []
    incidents.value = res?.incidents || []
  } catch (err) {
    error.value =
      err?.response?.data?.message || 'Unable to load heat map data.'
  } finally {
    loading.value = false
  }
}

function triggerGeoJsonUpload() {
  geoFileInput.value?.click()
}

async function onGeoJsonPicked(evt) {
  const file = evt.target.files?.[0]
  if (!file) return
  try {
    const text = await file.text()
    const parsed = JSON.parse(text)
    if (!parsed?.type) throw new Error('Invalid GeoJSON')
    customGeoJson.value = parsed
    toast.success(`Loaded custom GeoJSON (${file.name}).`)
  } catch {
    toast.error('Invalid GeoJSON file selected.')
  } finally {
    evt.target.value = ''
  }
}

function openIncidentModal(barangayName) {
  incidentBarangay.value = barangayName || 'Apokon'
  incidentModalOpen.value = true
}

async function handleIncidentSubmit(payload) {
  savingIncident.value = true
  try {
    const created = await submitMapIncident(payload)
    await logAction(
      'Heat Map',
      'Submitted field incident',
      `${created.no} · Brgy. ${created.barangay}`,
      created.details
    )
    incidentModalOpen.value = false
    toast.success(
      `Incident ${created.no} submitted for Brgy. ${created.barangay}.`
    )
    await loadHeatmap()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not submit incident.')
  } finally {
    savingIncident.value = false
  }
}

function printMap() {
  window.print()
}

watch([program, viewMode, baseLayer], ([prog, view, layer]) => {
  router.replace({ query: { ...route.query, program: prog, view, layer } })
  loadHeatmap()
})

onMounted(loadHeatmap)
</script>
