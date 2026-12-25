<template>
  <div class="hm" :class="{ closed: !open }">
    <div ref="el" class="hm-map"></div>

    <aside v-if="open" class="hm-panel">
      <header>
        <div><h1><i></i>Heat map</h1><p>{{ rangeText }} · {{ total }} {{ heatBy }}</p></div>
        <button aria-label="Hide panel" @click="open = false">‹</button>
      </header>
      <div class="body">
        <p v-if="error" role="alert" class="err">{{ error }}</p>
        <q-linear-progress v-if="loading" indeterminate color="primary" />
        <div class="g2">
          <div><span class="lab">Heat by</span>
            <div class="seg">
              <button v-for="v in ['records', 'incidents']" :key="v" :class="{ on: heatBy === v }" @click="heatBy = v">{{ v === 'records' ? 'Records' : 'Incidents' }}</button>
            </div>
          </div>
          <label><span class="lab">Period</span>
            <select :value="period" @change="$emit('update:period', $event.target.value)">
              <option v-for="o in periods" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
          </label>
        </div>
        <div class="chips">
          <button v-for="o in programs" :key="o.value" :class="{ on: program === o.value }" @click="$emit('update:program', o.value)">
            <i v-if="o.color" :style="{ background: o.color }"></i>{{ o.label }}
          </button>
        </div>
        <span class="lab">Show on map</span>
        <div class="ly">
          <label><input v-model="showIncidents" type="checkbox"><i style="background:#d32f2f"></i>Incidents</label>
          <label><input v-model="showEvents" type="checkbox"><i style="background:#136c3a"></i>Events</label>
        </div>
        <div class="stats">
          <div><span>Records</span><b>{{ data?.summary.services_total ?? 0 }}</b></div>
          <div><span>Hottest</span><b>{{ spots[0]?.name ?? 'None' }}</b></div>
          <div><span>Open incidents</span><b class="red">{{ data?.summary.open_incidents ?? 0 }}</b></div>
          <div><span>Events</span><b>{{ events.length }}</b></div>
        </div>
        <div class="tabs">
          <button v-for="t in tabs" :key="t.id" :class="{ on: tab === t.id }" @click="tab = t.id">{{ t.label }}<em v-if="t.n !== undefined">{{ t.n }}</em></button>
        </div>
        <p v-if="!rows.length && !loading" class="empty">Nothing in this period. Try a longer one.</p>
        <button v-for="(row, n) in rows" :key="row.key" class="it" @click="go(row.pos)">
          <span v-if="tab === 'spots'" class="rank">{{ n + 1 }}</span>
          <span class="txt">
            <strong>{{ row.name }}</strong><small>{{ row.note }}</small>
            <span v-if="row.share !== undefined" class="bar"><u :style="{ width: row.share + '%', background: shade(row.share) }"></u></span>
          </span>
          <b v-if="row.value !== undefined">{{ row.value }}</b>
        </button>
      </div>
    </aside>
    <button v-else class="rail" aria-label="Show panel" @click="open = true">›<span>Heat map</span></button>

    <div class="opts">
      <button class="float" :aria-expanded="optionsOpen" @click="optionsOpen = !optionsOpen">Map options ▾</button>
      <div v-if="optionsOpen" class="pop">
        <span class="lab">Map style</span>
        <div class="seg wrap"><button v-for="v in Object.keys(layers)" :key="v" :class="{ on: base === v }" @click="base = v">{{ v }}</button></div>
        <span class="lab">Display</span>
        <div class="seg"><button v-for="v in ['Dots', 'Heat map']" :key="v" :class="{ on: display === v }" @click="display = v">{{ v }}</button></div>
        <span class="lab">Outside Tagum</span>
        <div class="seg"><button v-for="(o, v) in outsides" :key="v" :class="{ on: outside === v }" @click="outside = v">{{ v }}</button></div>
        <div class="seg"><button @click="fitCity">All of Tagum</button></div>
      </div>
    </div>
    <div class="legend">
      <div v-if="legendOpen" class="pop">
        <strong>{{ display === 'Dots' ? 'Dots' : 'Heat map' }}: {{ heatBy }}</strong>
        <template v-if="display === 'Heat map'"><i class="grad"></i><p><span>Light</span><span>Dense</span></p></template>
        <small>Placed randomly inside each barangay, not at exact addresses.</small>
      </div>
      <button class="float" :aria-expanded="legendOpen" @click="legendOpen = !legendOpen">Legend</button>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { FC, CITY } from './tagumGeo'
import { createHeatLayer } from './heatLayer'

const props = defineProps({
  data: Object,
  loading: Boolean,
  error: String,
  program: String,
  period: String,
  focusIncidentId: [Number, String]
})
defineEmits(['update:program', 'update:period'])

const periods = [
  { label: 'Today', value: '1' }, { label: 'Last 7 days', value: '7' },
  { label: 'Last 30 days', value: '30' }, { label: 'This month', value: 'month' },
  { label: 'All time', value: 'all' }
]
const programs = [
  { label: 'All', value: 'all' }, { label: 'Vaccination', value: 'v', color: '#1d9a6c' },
  { label: 'Livestock', value: 'l', color: '#e08a1e' }, { label: 'Castration', value: 'c', color: '#7c3aed' }
]
const esri = 'https://server.arcgisonline.com/ArcGIS/rest/services/'
const layers = {
  Streets: ['World_Street_Map'],
  Light: ['Canvas/World_Light_Gray_Base'],
  Satellite: ['World_Imagery'],
  Hybrid: ['World_Imagery', 'Reference/World_Transportation', 'Reference/World_Boundaries_and_Places'],
  Plain: []
}
const outsides = { Visible: 0, Dimmed: 0.34, Hidden: 1 }
const base = ref('Satellite')
const display = ref('Heat map')
const outside = ref('Dimmed')
const optionsOpen = ref(false)
const legendOpen = ref(false)

const el = ref(null)
const open = ref(true)
const tab = ref('spots')
const heatBy = ref('records')
const showIncidents = ref(false)
const showEvents = ref(false)
let map, heat, markers, observer, tiles, mask, cityBounds

const key = (name) => String(name || '').trim().toLowerCase()
const esc = (s) => String(s).replace(/[&<>"]/g, (c) => `&#${c.charCodeAt(0)};`)
const barangays = computed(() => new Map((props.data?.barangays || []).map((b) => [key(b.name), b])))
const count = (name) => barangays.value.get(key(name))?.[heatBy.value === 'records' ? 'services_total' : 'incidents_total'] || 0
const total = computed(() => (props.data?.barangays || []).reduce((sum, b) => sum + count(b.name), 0))

const spots = computed(() => {
  const list = (props.data?.barangays || [])
    .map((b) => ({ key: b.name, name: b.name, value: count(b.name), pos: [Number(b.lat), Number(b.lng)] }))
    .filter((b) => b.value > 0)
    .sort((a, b) => b.value - a.value)
  return list.map((b) => ({ ...b, share: (b.value / list[0].value) * 100, note: `${Math.round((b.value / total.value) * 100)}% of Tagum` }))
})

function position (item) {
  const b = barangays.value.get(key(item.barangay))
  const lat = item.latitude ?? item.lat ?? b?.lat
  const lng = item.longitude ?? item.lng ?? b?.lng
  return lat == null || lng == null ? null : [Number(lat), Number(lng)]
}

const incidents = computed(() => (props.data?.incidents || []).map((i) => ({
  key: i.id,
  name: i.barangay || 'Unknown barangay',
  note: `${String(i.incident_date || '').slice(0, 10)}, ${Number(i.status) < 2 ? 'open' : 'resolved'}`,
  pos: position(i)
})))
const events = computed(() => (props.data?.events || []).map((e) => ({
  key: e.id,
  name: e.title || e.name || 'Event',
  note: `${e.barangay || 'No barangay'}, ${String(e.event_date || '').slice(0, 10)}`,
  pos: position(e)
})))
const rows = computed(() => ({ spots: spots.value, incidents: incidents.value, events: events.value })[tab.value])

const tabs = computed(() => [
  { id: 'spots', label: 'Hot spots' },
  { id: 'incidents', label: 'Incidents', n: incidents.value.length },
  { id: 'events', label: 'Events', n: events.value.length }
])
const shade = (share) => (share > 75 ? '#e0245e' : share > 50 ? '#f26b3a' : '#ffa534')
const rangeText = computed(() => {
  if (props.period === 'all') return 'All time'
  const to = new Date()
  const from = new Date()
  if (props.period === 'month') from.setDate(1)
  else from.setDate(from.getDate() - (Number(props.period) - 1))
  const short = (d) => d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric' })
  return props.period === '1' ? short(to) : `${short(from)} – ${short(to)}`
})

function setBase () {
  tiles.clearLayers()
  layers[base.value].forEach((name) => tiles.addLayer(L.tileLayer(`${esri}${name}/MapServer/tile/{z}/{y}/{x}`,
    { maxZoom: 18, maxNativeZoom: name.startsWith('Canvas') ? 16 : 17, attribution: 'Esri' })))
}

function fitCity () {
  map.fitBounds(cityBounds, { paddingTopLeft: [el.value.clientWidth > 900 && open.value ? 370 : 20, 20], paddingBottomRight: [20, 20] })
}

const rings = CITY.map((p) => p[0].map(([lng, lat]) => [lat, lng]))

function inside (x, y, polygon) {
  let hit = false
  for (const ring of polygon) {
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const [xi, yi] = ring[i]
      const [xj, yj] = ring[j]
      if ((yi > y) !== (yj > y) && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) hit = !hit
    }
  }
  return hit
}

// Fixed pseudo-random spots inside each barangay (they show density, not exact addresses)
const pools = new Map(FC.features.map((f, index) => {
  const g = f.geometry
  const parts = g.type === 'Polygon' ? [g.coordinates] : g.coordinates
  const bounds = L.geoJSON(f).getBounds()
  let seed = (index + 1) * 7919
  const random = () => (seed = (seed * 16807) % 2147483647) / 2147483647
  const points = []
  for (let n = 0; n < 8000 && points.length < 260; n++) {
    const x = bounds.getWest() + random() * (bounds.getEast() - bounds.getWest())
    const y = bounds.getSouth() + random() * (bounds.getNorth() - bounds.getSouth())
    if (parts.some((p) => inside(x, y, p))) points.push([y, x])
  }
  return [key(f.properties.name), points]
}))

function draw () {
  if (!map) return
  const scale = Math.max(1, Math.ceil((spots.value[0]?.value || 0) / 200))
  const points = [...pools].flatMap(([name, list]) => list.slice(0, Math.ceil(count(name) / scale)))
  heat.set(display.value === 'Heat map' ? points : [])
  markers.clearLayers()
  if (display.value === 'Dots') {
    points.forEach((p) => L.circleMarker(p, { radius: 4, color: '#fff', weight: 1, fillColor: '#ffa534', fillOpacity: 1, interactive: false }).addTo(markers))
  }
  const add = (list, color) => list.filter((r) => r.pos).forEach((r) =>
    L.circleMarker(r.pos, { radius: 7, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 })
      .bindTooltip(`<b>${esc(r.name)}</b><br>${esc(r.note)}`)
      .addTo(markers))
  if (showIncidents.value) add(incidents.value, '#d32f2f')
  if (showEvents.value) add(events.value, '#136c3a')
}

function go (pos) {
  if (!pos) return
  if (tab.value === 'incidents') showIncidents.value = true
  if (tab.value === 'events') showEvents.value = true
  map.setView(pos, 14)
}

function focus () {
  const target = incidents.value.find((i) => String(i.key) === String(props.focusIncidentId))
  if (!target) return
  tab.value = 'incidents'
  go(target.pos)
}

watch([() => props.data, heatBy, showIncidents, showEvents, display], draw)
watch(base, setBase)
watch(outside, (v) => mask.setStyle({ fillOpacity: outsides[v] }))
watch([() => props.data, () => props.focusIncidentId], focus)

onMounted(() => {
  map = L.map(el.value, { zoomControl: false, zoomAnimation: false, zoomSnap: 0.25 })
  L.control.zoom({ position: 'bottomright' }).addTo(map)
  tiles = L.layerGroup().addTo(map)
  setBase()
  cityBounds = L.latLngBounds(rings.flat())
  fitCity()
  mask = L.polygon([[[-85, -180], [-85, 180], [85, 180], [85, -180]], ...rings],
    { stroke: false, fillColor: '#0b2a1b', fillOpacity: outsides[outside.value], interactive: false }).addTo(map)
  L.geoJSON(FC, { style: { color: '#fff', weight: 1.2, opacity: 0.7, fillOpacity: 0 } })
    .eachLayer((layer) => layer.bindTooltip(() => {
      const name = layer.feature.properties.name
      return `<b>${esc(name)}</b><br>${count(name)} ${heatBy.value}`
    }, { sticky: true }).addTo(map))
  rings.forEach((r) => L.polyline(r, { color: '#f2c14e', weight: 2.4, interactive: false }).addTo(map))
  heat = createHeatLayer(map, rings)
  markers = L.layerGroup().addTo(map)
  observer = new ResizeObserver(() => map.invalidateSize())
  observer.observe(el.value)
  draw()
  focus()
})

onBeforeUnmount(() => {
  observer?.disconnect()
  map?.remove()
  map = null
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Figtree:wght@400;600;700;800&display=swap');
.hm,.hm-map{position:absolute;inset:0}
.hm{--w:360px;font-family:Figtree,Poppins,system-ui,sans-serif;color:#17261d}
.hm.closed{--w:48px}
.hm-map{z-index:0}
.hm button,.hm select{font:inherit;color:inherit;cursor:pointer}
.hm-panel,.rail{position:absolute;z-index:2;top:0;bottom:0;left:0;width:var(--w);box-shadow:8px 0 30px #0000004d}
.hm-panel{display:flex;flex-direction:column;background:#f6faf7}
header{display:flex;justify-content:space-between;align-items:flex-start;padding:16px;background:linear-gradient(135deg,#136c3a,#0d5430);color:#fff}
h1{display:flex;align-items:center;gap:8px;margin:0;font-size:19px;line-height:1.3;font-weight:800}
h1 i{width:10px;height:10px;border-radius:50%;background:linear-gradient(135deg,#ffd23f,#e0245e);box-shadow:0 0 0 3px #ffffff38}
header p{margin:3px 0 0;font-size:12px;opacity:.85}
.hm header button{width:30px;height:30px;border:0;border-radius:9px;background:#ffffff29;color:#fff;font-size:18px}
.body{flex:1;min-height:0;overflow:auto;padding:12px 14px 18px;scrollbar-width:thin}
.g2,.stats{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px}
.lab{display:block;margin:0 0 4px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#66756c}
.seg{display:flex;gap:3px;padding:3px;border-radius:11px;background:#e6eee9}
.seg.wrap{flex-wrap:wrap}
.hm .seg button{flex:1;border:0;border-radius:9px;padding:6px 8px;background:none;font-weight:700;font-size:12px;color:#4a5a50}
.hm .seg button.on{background:#fff;color:#136c3a;box-shadow:0 1px 4px #00000024}
.hm select{width:100%;height:36px;padding:0 8px;border:1.5px solid #d5e0d9;border-radius:10px;background:#fff;font-weight:600;font-size:13px}
.chips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.hm .chips button{display:flex;align-items:center;gap:5px;padding:4px 8px;border:1.5px solid #d5e0d9;border-radius:99px;background:#fff;font-weight:600;font-size:11px}
.hm .chips button.on{background:#136c3a;border-color:#136c3a;color:#fff}
.chips i,.ly i{width:9px;height:9px;border-radius:50%}
.ly{display:flex;gap:8px;margin-bottom:10px}
.ly label{flex:1;display:flex;align-items:center;gap:7px;padding:5px 10px;border:1.5px solid #d5e0d9;border-radius:10px;background:#fff;font-weight:600;font-size:12.5px;cursor:pointer}
.ly input{accent-color:#136c3a}
.stats{gap:7px}
.stats div{min-width:0;padding:7px 11px;border:1px solid #e1eae4;border-radius:12px;background:#fff}
.stats span{display:block;font-size:11px;font-weight:600;color:#66756c}
.stats b{display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;font-size:18px;font-weight:800}
.stats .red,.err{color:#b4231a}
.tabs{display:flex;margin-bottom:10px;border-bottom:2px solid #dfe8e2}
.hm .tabs button{flex:1;margin-bottom:-2px;padding:9px 4px;border:0;border-bottom:3px solid transparent;background:none;font-weight:700;font-size:13px;color:#66756c}
.hm .tabs button.on{color:#136c3a;border-bottom-color:#136c3a}
.tabs em{margin-left:5px;padding:1px 7px;border-radius:99px;background:#e1eae4;font-style:normal;font-size:11px}
.hm .it{display:flex;align-items:center;gap:10px;width:100%;margin-bottom:7px;padding:9px 11px;border:1.5px solid #e1eae4;border-radius:12px;background:#fff;text-align:left}
.hm .it:hover{border-color:#136c3a}
.rank{display:grid;place-items:center;flex:none;width:24px;height:24px;border-radius:8px;background:#e6eee9;font-size:12px;font-weight:800}
.txt{flex:1;min-width:0}
.txt strong,.txt small{display:block}
.txt small{font-size:11.5px;color:#66756c}
.bar{display:block;height:7px;margin-top:6px;overflow:hidden;border-radius:5px;background:#e6eee9}
.bar u{display:block;height:100%}
.it b{font-size:15px;font-weight:800}
.empty{padding:22px 10px;text-align:center;border:1.5px dashed #d5e0d9;border-radius:12px;color:#66756c;background:#fff}
.hm .rail{border:0;background:linear-gradient(180deg,#136c3a,#0d5430);color:#fff;font-weight:700}
.rail span{display:block;margin-top:12px;writing-mode:vertical-rl;display:inline-block}
.opts,.legend{position:absolute;z-index:1;left:calc(var(--w) + 12px)}
.opts{top:12px}
.legend{bottom:12px}
.hm .float{padding:8px 16px;border:0;border-radius:9px;background:#fff;box-shadow:0 2px 10px #0000004d;font-weight:700;font-size:13px}
.pop{width:250px;margin:8px 0;padding:12px;border-radius:12px;background:#fff;box-shadow:0 6px 24px #00000059}
.pop .lab{margin-top:8px}
.pop .seg+.seg{margin-top:10px}
.pop small{display:block;margin-top:6px;color:#66756c}
.grad{display:block;height:9px;margin-top:8px;border-radius:5px;background:linear-gradient(90deg,#2ecc40,#ffe600,#ff1f1f)}
.pop p{display:flex;justify-content:space-between;margin:2px 0 0;font-size:11px}
@media(max-width:900px){.hm{--w:100%}.hm .hm-panel{top:auto;height:50%}.hm .rail{top:auto;height:44px}.rail span{writing-mode:horizontal-tb;margin:0 0 0 8px}.opts,.legend{left:12px}.legend{display:none}}
</style>