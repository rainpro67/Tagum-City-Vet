<template>
  <div class="vrms-map-shell">
    <div
      class="vrms-map-viewport"
      :style="{
        height,
        transform: tilt > 0 ? `perspective(1200px) rotateX(${tilt}deg)` : 'none'
      }"
    >
      <div ref="mapContainer" class="vrms-leaflet-root" />
    </div>

    <!-- Legend overlay -->
    <div class="vrms-map-legend">
      <span class="text-caption text-weight-bold">Activity Intensity</span>
      <div class="row items-center q-gutter-xs q-mt-xs">
        <span class="vrms-swatch" style="background: #dcfce7" />
        <span class="text-caption">Low</span>
        <span class="vrms-swatch" style="background: #4ade80" />
        <span class="text-caption">Moderate</span>
        <span class="vrms-swatch" style="background: #15803d" />
        <span class="text-caption">High</span>
        <span class="vrms-swatch" style="background: #f59e0b" />
        <span class="text-caption">Hotspot</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import {
  TAGUM_BARANGAY_GEOJSON,
  TAGUM_CITY_BOUNDARY
} from '@/config/tagumGeoJson'

const props = defineProps({
  barangays: { type: Array, default: () => [] },
  incidents: { type: Array, default: () => [] },
  program: { type: String, default: 'all' },
  viewMode: { type: String, default: 'heat' }, // 'heat' | 'dots'
  baseLayer: { type: String, default: 'streets' }, // streets | light | satellite | hybrid | plain
  tilt: { type: Number, default: 0 },
  customGeoJson: { type: Object, default: null },
  height: { type: String, default: '460px' }
})

const emit = defineEmits(['select-barangay'])

const mapContainer = ref(null)
let map = null
let tileLayer = null
let geoLayer = null
let markersLayer = null

const TILE_URLS = {
  streets: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
  light: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
  satellite:
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
  hybrid:
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
}

function getColorForIntensity(intensity) {
  if (intensity >= 140) return '#f59e0b'
  if (intensity >= 95) return '#15803d'
  if (intensity >= 55) return '#4ade80'
  return '#bbf7d0'
}

function syncBaseLayer() {
  if (!map) return
  if (tileLayer) {
    map.removeLayer(tileLayer)
    tileLayer = null
  }
  if (props.baseLayer !== 'plain') {
    const url = TILE_URLS[props.baseLayer] || TILE_URLS.streets
    tileLayer = L.tileLayer(url, { maxZoom: 18, attribution: '' })
    tileLayer.addTo(map)
  }
}

function renderOverlays() {
  if (!map) return
  if (geoLayer) {
    map.removeLayer(geoLayer)
    geoLayer = null
  }
  if (markersLayer) {
    map.removeLayer(markersLayer)
    markersLayer = null
  }

  const byName = new Map(props.barangays.map(b => [b.name, b]))
  const geoSource = props.customGeoJson || TAGUM_BARANGAY_GEOJSON

  // City boundary + 23 Barangay polygons
  geoLayer = L.layerGroup()

  if (!props.customGeoJson && TAGUM_CITY_BOUNDARY) {
    L.geoJSON(TAGUM_CITY_BOUNDARY, {
      style: {
        color: '#0e5230',
        weight: 2.5,
        dashArray: '6 4',
        fillOpacity: 0
      }
    }).addTo(geoLayer)
  }

  if (geoSource) {
    L.geoJSON(geoSource, {
      style: feature => {
        const name = feature.properties?.name || feature.properties?.NAME || ''
        const stats = byName.get(name)
        const intensity = stats?.intensity ?? 40
        return {
          color: '#136c3a',
          weight: props.viewMode === 'heat' ? 1.4 : 1,
          fillColor: getColorForIntensity(intensity),
          fillOpacity: props.viewMode === 'heat' ? 0.56 : 0.14
        }
      },
      onEachFeature: (feature, layer) => {
        const name =
          feature.properties?.name || feature.properties?.NAME || 'Barangay'
        const stats = byName.get(name)
        layer.bindTooltip(
          `<strong>Brgy. ${name}</strong><br/>Activity index: ${stats?.intensity ?? 0}<br/>Open incidents: ${stats?.openIncidents ?? 0}`,
          { sticky: true }
        )
        layer.on('click', () => {
          emit('select-barangay', stats || { name })
        })
      }
    }).addTo(geoLayer)
  }

  geoLayer.addTo(map)

  markersLayer = L.layerGroup()
  if (props.viewMode === 'dots') {
    props.barangays.forEach(b => {
      if (!b.lat || !b.lng) return
      const radius = Math.max(
        7,
        Math.min(24, Math.round((b.intensity || 20) / 7))
      )
      const circle = L.circleMarker([b.lat, b.lng], {
        radius,
        color: '#0e5230',
        weight: 1.5,
        fillColor: getColorForIntensity(b.intensity),
        fillOpacity: 0.78
      })
      circle.bindTooltip(
        `<strong>Brgy. ${b.name}</strong><br/>Clients: ${b.registeredClients} · Pets: ${b.petsCount} · Livestock: ${b.livestockHeads}`
      )
      circle.on('click', () => emit('select-barangay', b))
      circle.addTo(markersLayer)
    })

    props.incidents.forEach(inc => {
      if (!inc.lat || !inc.lng) return
      const incColor =
        inc.st === 0 ? '#c62828' : inc.st === 1 ? '#e08a1e' : '#1f8a43'
      const dot = L.circleMarker([inc.lat, inc.lng], {
        radius: 6,
        color: '#ffffff',
        weight: 1.5,
        fillColor: incColor,
        fillOpacity: 0.95
      })
      dot.bindTooltip(
        `<strong>${inc.no}</strong> (${inc.animal})<br/>Brgy. ${inc.barangay}<br/>${inc.landmark || inc.details}`
      )
      dot.addTo(markersLayer)
    })
  }
  markersLayer.addTo(map)
}

onMounted(() => {
  if (!mapContainer.value) return
  map = L.map(mapContainer.value, {
    center: [7.4479, 125.8078],
    zoom: 12,
    zoomControl: true
  })
  syncBaseLayer()
  renderOverlays()
})

watch(() => props.baseLayer, syncBaseLayer)
watch(
  () => [
    props.barangays,
    props.incidents,
    props.program,
    props.viewMode,
    props.customGeoJson
  ],
  renderOverlays,
  { deep: true }
)

onBeforeUnmount(() => {
  if (map) {
    map.remove()
    map = null
  }
})
</script>

<style scoped lang="scss">
.vrms-map-shell {
  position: relative;
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--vrms-line);
  background: #e9f2ec;
}

.vrms-map-viewport {
  width: 100%;
  transition: transform 0.25s ease;
  transform-origin: center center;
}

.vrms-leaflet-root {
  width: 100%;
  height: 100%;
  min-height: 300px;
}

.vrms-map-legend {
  position: absolute;
  bottom: 12px;
  left: 12px;
  z-index: 450;
  background: rgba(255, 255, 255, 0.94);
  color: #17261d;
  padding: 8px 12px;
  border-radius: 10px;
  border: 1px solid #d5e2da;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

.vrms-swatch {
  display: inline-block;
  width: 12px;
  height: 12px;
  border-radius: 3px;
  border: 1px solid rgba(0, 0, 0, 0.15);
}
</style>
