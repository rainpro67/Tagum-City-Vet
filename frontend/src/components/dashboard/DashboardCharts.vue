<template>
  <div class="row q-col-gutter-md">
    <div class="col-12 col-lg-7">
      <q-card class="vrms-card q-pa-md full-height" flat>
        <div class="row items-center justify-between q-mb-sm">
          <div>
            <div class="text-subtitle1 text-weight-bold">
              Monthly Program Volume (2026)
            </div>
            <div class="text-caption vrms-muted">
              Vaccination, Livestock, and Castration services across Tagum City
            </div>
          </div>
          <q-btn-toggle
            v-model="trendType"
            dense
            no-caps
            unelevated
            toggle-color="primary"
            :options="[
              { label: 'Bar', value: 'bar' },
              { label: 'Line', value: 'line' }
            ]"
          />
        </div>
        <div style="height: 270px; position: relative">
          <canvas ref="trendCanvas" />
        </div>
      </q-card>
    </div>

    <div class="col-12 col-lg-5">
      <q-card class="vrms-card q-pa-md full-height" flat>
        <div class="row items-center justify-between q-mb-sm">
          <div>
            <div class="text-subtitle1 text-weight-bold">
              {{
                rightChartMode === 'species'
                  ? 'Animal Species Share'
                  : 'Incident Breakdown'
              }}
            </div>
            <div class="text-caption vrms-muted">
              Switch between registered animal share & incident categories
            </div>
          </div>
          <q-btn-toggle
            v-model="rightChartMode"
            dense
            no-caps
            unelevated
            toggle-color="primary"
            :options="[
              { label: 'Species', value: 'species' },
              { label: 'Incidents', value: 'incidents' }
            ]"
          />
        </div>
        <div style="height: 270px; position: relative">
          <canvas ref="sideCanvas" />
        </div>
      </q-card>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Chart from 'chart.js/auto'

const props = defineProps({
  charts: {
    type: Object,
    default: () => ({ monthly: [], speciesShare: [], incidentBreakdown: [] })
  },
  program: { type: String, default: 'all' }
})

const trendCanvas = ref(null)
const sideCanvas = ref(null)
const trendType = ref('bar')
const rightChartMode = ref('species')

let trendChart = null
let sideChart = null

function renderTrendChart() {
  if (!trendCanvas.value) return
  if (trendChart) trendChart.destroy()
  const monthly = props.charts?.monthly || []
  const labels = monthly.map(m => m.label)
  const datasets = []

  if (props.program === 'all' || props.program === 'vaccination') {
    datasets.push({
      label: 'Vaccination',
      data: monthly.map(m => m.vaccination),
      backgroundColor: '#1d9a6c',
      borderColor: '#1d9a6c',
      tension: 0.35
    })
  }
  if (props.program === 'all' || props.program === 'livestock') {
    datasets.push({
      label: 'Livestock',
      data: monthly.map(m => m.livestock),
      backgroundColor: '#e08a1e',
      borderColor: '#e08a1e',
      tension: 0.35
    })
  }
  if (props.program === 'all' || props.program === 'castration') {
    datasets.push({
      label: 'Castration',
      data: monthly.map(m => m.castration),
      backgroundColor: '#7c3aed',
      borderColor: '#7c3aed',
      tension: 0.35
    })
  }

  trendChart = new Chart(trendCanvas.value, {
    type: trendType.value,
    data: { labels, datasets },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' }
      },
      scales: {
        y: { beginAtZero: true }
      }
    }
  })
}

function renderSideChart() {
  if (!sideCanvas.value) return
  if (sideChart) sideChart.destroy()

  if (rightChartMode.value === 'species') {
    const share = props.charts?.speciesShare || []
    sideChart = new Chart(sideCanvas.value, {
      type: 'doughnut',
      data: {
        labels: share.map(s => s.label),
        datasets: [
          {
            data: share.map(s => s.value),
            backgroundColor: [
              '#136c3a',
              '#1d9a6c',
              '#e08a1e',
              '#7c3aed',
              '#2f9bff'
            ]
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
      }
    })
  } else {
    const inc = props.charts?.incidentBreakdown || []
    sideChart = new Chart(sideCanvas.value, {
      type: 'bar',
      data: {
        labels: inc.map(i => i.label),
        datasets: [
          {
            label: 'Reports',
            data: inc.map(i => i.value),
            backgroundColor: ['#3b82f6', '#f59e0b', '#ef4444', '#9333ea']
          }
        ]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true } }
      }
    })
  }
}

watch(() => [props.charts, props.program, trendType.value], renderTrendChart, {
  deep: true
})

watch(() => [props.charts, rightChartMode.value], renderSideChart, {
  deep: true
})

onMounted(() => {
  renderTrendChart()
  renderSideChart()
})

onBeforeUnmount(() => {
  if (trendChart) trendChart.destroy()
  if (sideChart) sideChart.destroy()
})
</script>
