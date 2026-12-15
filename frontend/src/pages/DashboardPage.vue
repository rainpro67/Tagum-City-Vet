<template>
  <div id="dsh" class="dashboard-page">
    <header class="dashboard-head">
      <div class="t">
        <h1>Dashboard</h1>
        <p>{{ dashboardSummary }}</p>
      </div>

      <div class="hd-r">
        <div class="clk">
          <div class="clk-t">{{ clockTime }}</div>
          <div class="clk-d">{{ clockDate }}</div>
          <div class="clk-l"><i aria-hidden="true"></i><b>Live</b><span>· updated</span><em>just now</em></div>
        </div>
        <label class="period-select">
          <span class="sr-only">Select period</span>
          <select v-model="period">
            <option v-for="choice in periods" :key="choice.value" :value="choice.value">{{ choice.label }}</option>
          </select>
        </label>
      </div>
    </header>

    <div v-if="period === 'custom'" class="custom-range">
      <input v-model="customFrom" type="date" aria-label="From date">
      <span>to</span>
      <input v-model="customTo" type="date" aria-label="To date">
    </div>

    <div v-if="error" class="load-error" role="alert">{{ error }}</div>

    <main class="dashboard-main">
      <KpiCards :items="kpis" />

      <section class="mid-dashboard" aria-label="Dashboard activity">
        <div class="dashboard-maincol">
          <BookingsStrip
            :walk-ins="walkIns"
            :walk-ins-by-day="walkInsByDay"
            :appointments="upcomingBookings"
          />
          <div class="insights-grid">
            <AnimalStats
              :pets="animalStats.pets"
              :livestock="animalStats.livestock"
              :pet-total="animalStats.petTotal"
              :livestock-total="animalStats.livestockTotal"
            />
            <BarangayRank :rows="barangayRanking" />
          </div>
        </div>
        <div class="dashboard-sidecol">
          <StockSummary :items="stockItems" :attention="stockAttention" />
          <EventsCard :events="events" />
        </div>
      </section>

      <section class="below-dashboard">
        <section class="services-row" aria-label="Services">
          <article v-for="service in serviceCounts" :key="service.key" class="service-card" :class="`svc-${service.key}`">
            <span>{{ service.label }}</span>
            <b>{{ Number(service.value).toLocaleString() }}</b>
            <small>{{ metricLabel }} in this period</small>
          </article>
        </section>
        <ActivityCharts :charts="charts" />
        <RecentActivity :records="recentActivity" />
      </section>
    </main>

    <div v-if="loading" class="ld" role="status" aria-live="polite">Loading records…</div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import ActivityCharts from '../components/dashboard/ActivityCharts.vue'
import AnimalStats from '../components/dashboard/AnimalStats.vue'
import BarangayRank from '../components/dashboard/BarangayRank.vue'
import BookingsStrip from '../components/dashboard/BookingsStrip.vue'
import EventsCard from '../components/dashboard/EventsCard.vue'
import KpiCards from '../components/dashboard/KpiCards.vue'
import RecentActivity from '../components/dashboard/RecentActivity.vue'
import StockSummary from '../components/dashboard/StockSummary.vue'
import { useDashboard } from '../composables/useDashboard'

const periods = [
  { value: 'today', label: 'Daily' },
  { value: 'yesterday', label: 'Yesterday' },
  { value: '7', label: 'Weekly' },
  { value: '30', label: 'Monthly' },
  { value: 'month', label: 'This month' },
  { value: 'custom', label: 'Custom' },
]

const now = ref(new Date())
let clockTimer = null

const {
  period,
  customFrom,
  customTo,
  dateRange,
  metricLabel,
  records,
  upcomingBookings,
  events,
  walkIns,
  walkInsByDay,
  animalStats,
  barangayRanking,
  serviceCounts,
  stockItems,
  stockAttention,
  kpis,
  charts,
  recentActivity,
  loading,
  error,
  loadDashboard,
} = useDashboard()

const clockTime = computed(() => now.value.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit' }))
const clockDate = computed(() => now.value.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }))
const dashboardSummary = computed(() => {
  const date = new Date(`${dateRange.value.to}T00:00:00`)
  const label = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
  const periodLabel = period.value === 'today' ? `${label} (today)` : period.value === 'yesterday' ? `${label} (yesterday)` : `${dateRange.value.from} – ${dateRange.value.to}`
  return `${periodLabel} · ${records.value.length.toLocaleString()} records`
})

watch([period, customFrom, customTo], loadDashboard)

onMounted(() => {
  loadDashboard()
  clockTimer = setInterval(() => { now.value = new Date() }, 1000)
})

onBeforeUnmount(() => {
  if (clockTimer) clearInterval(clockTimer)
})
</script>

<style>
#dsh{--g:#136c3a;--g2:#0e5230;--pu:#136c3a;--ink:#17261d;--mut:#66756c;--line:#e0e8e3;--bg:#eef5f0;color:var(--ink);font:14px/1.5 Poppins,system-ui,sans-serif;box-sizing:border-box}
#dsh *{box-sizing:border-box}
#dsh.dashboard-page{width:calc(100% + 16px);height:calc(var(--vrms-vh,100vh) - 42px);margin-right:-16px;overflow:hidden;padding:16px 0 12px;background:transparent}
#dsh h1,#dsh h2,#dsh h3{margin:0}
#dsh button:focus-visible,#dsh input:focus-visible{outline:2px solid var(--g);outline-offset:2px}
#dsh .dashboard-head{display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center;justify-content:space-between}
#dsh .dashboard-head h1{font-size:40px;line-height:1.05;color:var(--g);font-weight:800;letter-spacing:-.025em}
#dsh .dashboard-head p{margin:7px 0 0;font-size:13px;color:var(--mut)}
#dsh .hd-r{display:flex;flex-wrap:wrap;gap:34px;align-items:center;margin-left:auto}
#dsh .clk{text-align:right;font-family:Figtree,Poppins,system-ui,sans-serif;line-height:1.18;white-space:nowrap;flex:none}
#dsh .clk-t{font-size:32px;font-weight:800;color:var(--g);letter-spacing:.01em;font-variant-numeric:tabular-nums;min-width:8.6ch}
#dsh .clk-d{font-size:13px;font-weight:500;color:#66756c;margin-top:2px}
#dsh .clk-l{display:flex;align-items:center;justify-content:flex-end;gap:5px;font-size:12px;color:#66756c;margin-top:1px}
#dsh .clk-l i{width:9px;height:9px;border-radius:50%;background:#1f9d55;flex:none}
#dsh .clk-l b{font-weight:700;color:var(--g)}
#dsh .clk-l em{font-style:normal;font-weight:600;color:#1b2a21}
#dsh .period-select{position:relative;display:block;width:150px;height:46px}
#dsh .period-select:after{content:"";position:absolute;right:17px;top:19px;width:6px;height:6px;border-right:1.5px solid #136c3a;border-bottom:1.5px solid #136c3a;transform:rotate(45deg);pointer-events:none}
#dsh .period-select select{width:100%;height:100%;appearance:none;padding:0 38px 0 17px;border:1px solid #74b28d;border-radius:13px;background:#e8f4ec;color:#136c3a;font:600 13px Figtree,Poppins,system-ui,sans-serif;cursor:pointer}
#dsh .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
#dsh .custom-range{display:flex;justify-content:flex-end;align-items:center;gap:7px;margin-top:8px;color:var(--mut);font-size:12px}
#dsh .custom-range input{padding:5px 8px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--ink);font:inherit}
#dsh main{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;margin-top:22px}
#dsh main>*{min-width:0}
#dsh .mid-dashboard{display:grid;grid-template-columns:minmax(0,3.2fr) minmax(0,1fr);gap:12px;min-width:0}
#dsh .dashboard-maincol{display:grid;grid-template-rows:138px 343px;gap:12px;min-width:0}
#dsh .insights-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;min-width:0}
#dsh .dashboard-sidecol{display:grid;grid-template-rows:228px minmax(0,1fr);gap:12px;width:100%;height:493px;min-width:0;min-height:0}
#dsh .dashboard-sidecol>*{min-height:0}
#dsh .services-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
#dsh .service-card{display:grid;grid-template-columns:1fr auto;align-items:center;gap:2px 12px;padding:12px 16px;background:#fff;border:1px solid var(--line);border-top:3px solid var(--g);border-radius:12px;box-shadow:0 1px 3px rgba(20,60,35,.08)}
#dsh .service-card span{font-size:12.5px;color:var(--mut)}
#dsh .service-card b{grid-column:2;grid-row:1/3;font-size:24px;color:var(--g);font-variant-numeric:tabular-nums}
#dsh .service-card small{font-size:11px;color:var(--mut)}
#dsh .svc-c{border-top-color:#7c3aed}
#dsh .svc-c b{color:#7c3aed}
#dsh .svc-l{border-top-color:#e08a1e}
#dsh .svc-l b{color:#e08a1e}
#dsh .below-dashboard{display:grid;gap:12px;min-width:0}
#dsh .ld{position:fixed;inset:0;background:rgba(255,255,255,.7);display:grid;place-items:center;z-index:3000;font-weight:600;color:var(--g);pointer-events:none}
#dsh .load-error{margin-top:12px;padding:10px 14px;border:1px solid #f0c3bf;border-radius:10px;background:#fdecea;color:#8f1a13;font-size:13px}
#dsh .empty{color:var(--mut);padding:24px;text-align:center}
@media(max-width:1100px){#dsh .mid-dashboard{grid-template-columns:minmax(0,1fr)}#dsh .dashboard-maincol{grid-template-rows:auto}#dsh .dashboard-sidecol{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:auto;height:auto}#dsh .services-row{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:820px){#dsh.dashboard-page{width:auto;height:calc(var(--vrms-vh,100vh) - 42px);min-height:0;margin-right:0;padding:16px 0 12px}#dsh .dashboard-head{align-items:flex-start}#dsh .dashboard-head h1{font-size:32px}#dsh .hd-r{width:100%;margin-left:0;justify-content:space-between;gap:16px}#dsh .insights-grid,#dsh .dashboard-sidecol{grid-template-columns:1fr;grid-template-rows:auto}#dsh .dashboard-sidecol{height:auto}#dsh .services-row{grid-template-columns:1fr}#dsh .charts{grid-template-columns:1fr}}
</style>
