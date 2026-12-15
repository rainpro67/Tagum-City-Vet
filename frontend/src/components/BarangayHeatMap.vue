<template>
  <div class="vrms-card overflow-hidden">
    <div class="row items-center justify-between q-px-md q-py-sm bg-grey-1" style="border-bottom: 1px solid var(--vrms-line)">
      <div class="row items-center q-gutter-sm">
        <q-icon name="local_fire_department" color="positive" size="22px" />
        <div>
          <div class="text-subtitle2 text-weight-bold text-primary">Tagum City Barangay Heat Map</div>
          <div class="text-caption text-grey-7">23 barangays · click a marker or barangay to inspect</div>
        </div>
      </div>

      <div class="row items-center q-gutter-xs no-print">
        <q-btn-toggle
          v-model="mapStyle"
          dense
          unelevated
          no-caps
          size="sm"
          toggle-color="primary"
          color="white"
          text-color="grey-8"
          :options="[
            { label: 'Streets', value: 'streets' },
            { label: 'Light', value: 'light' },
            { label: 'Satellite', value: 'sat' },
          ]"
        />
        <q-btn-toggle
          v-model="displayMode"
          dense
          unelevated
          no-caps
          size="sm"
          toggle-color="secondary"
          color="white"
          text-color="grey-8"
          :options="[
            { label: 'Heat', value: 'heat' },
            { label: 'Dots', value: 'dots' },
          ]"
        />
        <q-chip
          clickable
          dense
          :outline="!showIncidents"
          color="negative"
          text-color="white"
          icon="warning"
          @click="showIncidents = !showIncidents"
        >
          Incidents ({{ incidents.length }})
        </q-chip>
        <q-chip
          clickable
          dense
          :outline="!showEvents"
          color="primary"
          text-color="white"
          icon="event"
          @click="showEvents = !showEvents"
        >
          Events ({{ events.length }})
        </q-chip>
      </div>
    </div>

    <div class="row">
      <div class="col-12 col-md-8 relative-position">
        <div ref="mapEl" style="height: 470px; width: 100%; z-index: 1"></div>
      </div>
      <div class="col-12 col-md-4 q-pa-md" style="border-left: 1px solid var(--vrms-line); max-height: 470px; overflow-y: auto">
        <div class="text-subtitle2 text-weight-bold text-primary q-mb-xs">
          {{ selectedBarangay ? selectedBarangay.name : 'Barangay Overview' }}
        </div>
        <div v-if="selectedBarangay" class="q-mb-md">
          <div class="row q-col-gutter-sm q-mb-sm">
            <div class="col-6">
              <div class="q-pa-sm bg-red-1 rounded-borders text-center">
                <div class="text-h6 text-weight-bold text-negative">{{ selectedBarangay.incidents_open }}</div>
                <div class="text-caption text-grey-8">Open Incidents</div>
              </div>
            </div>
            <div class="col-6">
              <div class="q-pa-sm bg-green-1 rounded-borders text-center">
                <div class="text-h6 text-weight-bold text-primary">{{ selectedBarangay.services_total }}</div>
                <div class="text-caption text-grey-8">Services Recorded</div>
              </div>
            </div>
          </div>
          <q-btn flat dense no-caps color="primary" label="Show all barangays" @click="selectedBarangay = null" />
        </div>

        <div class="text-caption text-weight-bold text-grey-7 text-uppercase q-mb-xs">
          Top Incident Barangays
        </div>
        <q-list dense separator>
          <q-item
            v-for="b in sortedBarangays.slice(0, 12)"
            :key="b.name"
            clickable
            :active="selectedBarangay?.name === b.name"
            active-class="bg-green-1"
            @click="focusBarangay(b)"
          >
            <q-item-section>
              <q-item-label class="text-weight-medium">{{ b.name }}</q-item-label>
              <q-item-label caption>{{ b.services_total }} services · {{ b.incidents_open }} open</q-item-label>
            </q-item-section>
            <q-item-section side>
              <span class="vrms-pill" :class="b.incidents_total > 0 ? 'vrms-pill--danger' : 'vrms-pill--neutral'">
                {{ b.incidents_total }}
              </span>
            </q-item-section>
          </q-item>
        </q-list>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { INCIDENT_TYPES, TAGUM_BARANGAYS } from '@/assets/tagumBarangays'

const props = defineProps({
  barangays: { type: Array, default: () => [] },
  incidents: { type: Array, default: () => [] },
  events: { type: Array, default: () => [] },
  focusIncidentId: { type: Number, default: null },
})

const mapEl = ref(null)
const mapStyle = ref('streets')
const displayMode = ref('heat')
const showIncidents = ref(true)
const showEvents = ref(true)
const selectedBarangay = ref(null)

let map = null
let tileLayer = null
let overlayGroup = null

const TILE_URLS = {
  streets: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
  light: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}.png',
  sat: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
}

const mergedBarangays = computed(() => {
  const byName = Object.fromEntries((props.barangays || []).map(b => [b.name, b]))
  return TAGUM_BARANGAYS.map(base => ({
    ...base,
    incidents_total: byName[base.name]?.incidents_total || 0,
    incidents_open: byName[base.name]?.incidents_open || 0,
    services_total: byName[base.name]?.services_total || 0,
  }))
})

const sortedBarangays = computed(() =>
  [...mergedBarangays.value].sort((a, b) => b.incidents_total - a.incidents_total || b.services_total - a.services_total),
)

function setTiles() {
  if (!map) return
  if (tileLayer) map.removeLayer(tileLayer)
  const fallback = TILE_URLS[mapStyle.value] === TILE_URLS.light
    ? 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'
    : TILE_URLS[mapStyle.value]
  tileLayer = L.tileLayer(fallback, { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map)
}

function renderLayers() {
  if (!map || !overlayGroup) return
  overlayGroup.clearLayers()

  mergedBarangays.value.forEach((b) => {
    const score = b.incidents_total * 2 + b.services_total
    if (displayMode.value === 'heat') {
      const radius = Math.max(220, Math.min(950, 220 + score * 95))
      const color = b.incidents_open > 0 ? '#dc2626' : b.incidents_total > 0 ? '#f59e0b' : '#1f7a3d'
      const circle = L.circle([b.lat, b.lng], {
        radius,
        color,
        weight: 1.5,
        fillColor: color,
        fillOpacity: b.incidents_total > 0 ? 0.28 : 0.14,
      })
      circle.bindTooltip(`<b>${b.name}</b><br>${b.incidents_total} incidents (${b.incidents_open} open)<br>${b.services_total} services`)
      circle.on('click', () => { selectedBarangay.value = b })
      overlayGroup.addLayer(circle)
    } else {
      const dot = L.circleMarker([b.lat, b.lng], {
        radius: 6 + Math.min(10, b.incidents_total * 2),
        color: '#0f5a2c',
        weight: 2,
        fillColor: b.incidents_open > 0 ? '#dc2626' : '#2f9a58',
        fillOpacity: 0.85,
      })
      dot.bindTooltip(`<b>${b.name}</b><br>${b.incidents_total} incidents`)
      dot.on('click', () => { selectedBarangay.value = b })
      overlayGroup.addLayer(dot)
    }
  })

  if (showIncidents.value) {
    props.incidents.forEach((inc) => {
      if (!inc.latitude || !inc.longitude) return
      const meta = INCIDENT_TYPES[inc.type_index] || INCIDENT_TYPES[0]
      const pin = L.circleMarker([inc.latitude, inc.longitude], {
        radius: inc.id === props.focusIncidentId ? 10 : 7,
        color: '#ffffff',
        weight: 2,
        fillColor: meta.color,
        fillOpacity: 0.95,
      })
      pin.bindPopup(
        `<div style="min-width:180px">
          <b>${inc.incident_no} · ${inc.type_label}</b><br>
          <span>${inc.animal} · Brgy. ${inc.barangay}</span><br>
          <small>${inc.details}</small>
        </div>`,
      )
      overlayGroup.addLayer(pin)
      if (inc.id === props.focusIncidentId) {
        map.flyTo([inc.latitude, inc.longitude], 15, { duration: 0.6 })
        pin.openPopup()
      }
    })
  }

  if (showEvents.value) {
    props.events.forEach((ev) => {
      const brgy = TAGUM_BARANGAYS.find(b => b.name === ev.barangay)
      if (!brgy) return
      const marker = L.circleMarker([brgy.lat + 0.0015, brgy.lng - 0.0015], {
        radius: 8,
        color: '#ffffff',
        weight: 2,
        fillColor: '#0f5a2c',
        fillOpacity: 0.95,
      })
      marker.bindPopup(`<b>Event: ${ev.title}</b><br>${ev.location}<br>${ev.event_date} (${ev.status})`)
      overlayGroup.addLayer(marker)
    })
  }
}

function focusBarangay(b) {
  selectedBarangay.value = b
  if (map) {
    map.flyTo([b.lat, b.lng], 14, { duration: 0.5 })
  }
}

onMounted(() => {
  map = L.map(mapEl.value, { zoomControl: true }).setView([7.4470, 125.8117], 12)
  overlayGroup = L.layerGroup().addTo(map)
  setTiles()
  renderLayers()
})

onBeforeUnmount(() => {
  if (map) {
    map.remove()
    map = null
  }
})

watch(mapStyle, setTiles)
watch([displayMode, showIncidents, showEvents, () => props.barangays, () => props.incidents, () => props.events, () => props.focusIncidentId], renderLayers, { deep: true })
</script>
