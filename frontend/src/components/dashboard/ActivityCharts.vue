<template>
  <section class="charts">
    <article class="card">
      <h2>Services over time</h2>
      <div class="cv"><canvas ref="trendCanvas"></canvas></div>
    </article>
    <article class="card">
      <h2>Services by category</h2>
      <div class="cv"><canvas ref="categoryCanvas"></canvas></div>
    </article>
    <article class="card">
      <h2>Top animal species</h2>
      <div class="cv"><canvas ref="speciesCanvas"></canvas></div>
    </article>
  </section>
</template>

<script setup>
import { Chart, registerables } from 'chart.js'
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

Chart.register(...registerables)
Chart.defaults.font.family = 'Poppins, system-ui, sans-serif'
Chart.defaults.color = '#5b6b62'

const props = defineProps({
  charts: { type: Object, required: true },
})

const trendCanvas = ref(null)
const categoryCanvas = ref(null)
const speciesCanvas = ref(null)
let instances = []

function clearCharts() {
  instances.forEach((chart) => chart.destroy())
  instances = []
}

function createCharts() {
  clearCharts()
  if (!trendCanvas.value || !categoryCanvas.value || !speciesCanvas.value) return

  const gridColor = '#e8f0ea'
  instances = [
    new Chart(trendCanvas.value, {
      type: 'bar',
      data: {
        labels: props.charts.trend.labels,
        datasets: [{ data: props.charts.trend.values, backgroundColor: '#136c3a', borderRadius: 3 }],
      },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } } },
      },
    }),
    new Chart(categoryCanvas.value, {
      type: 'doughnut',
      data: {
        labels: props.charts.category.labels,
        datasets: [{ data: props.charts.category.values, backgroundColor: ['#136c3a', '#7c3aed', '#e0a800', '#4aa3df'], borderWidth: 2 }],
      },
      options: {
        maintainAspectRatio: false,
        cutout: '58%',
        plugins: { legend: { position: 'right', labels: { boxWidth: 12 } } },
      },
    }),
    new Chart(speciesCanvas.value, {
      type: 'bar',
      data: {
        labels: props.charts.species.labels,
        datasets: [{ data: props.charts.species.values, backgroundColor: '#e08a1e', borderRadius: 3 }],
      },
      options: {
        indexAxis: 'y',
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } },
      },
    }),
  ]
}

onMounted(createCharts)
watch(() => props.charts, async () => {
  await nextTick()
  createCharts()
}, { deep: true })
onBeforeUnmount(clearCharts)
</script>

<style scoped>
.charts{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) minmax(0,1.2fr);gap:16px;min-width:0}
.card{display:flex;flex-direction:column;min-width:0;min-height:0;padding:10px 14px;background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(20,60,35,.08),0 0 0 1px #e0e8e3}
.card h2{font-size:15px;line-height:1.2;margin:0 0 8px;font-weight:600}
.cv{height:230px;position:relative;flex:1;min-height:190px;min-width:0}
@media(max-width:1100px){.charts{grid-template-columns:1fr}.cv{height:220px}}
</style>
