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

    </main>

    <div v-if="loading" class="ld" role="status" aria-live="polite">Loading records…</div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AnimalStats from '../components/dashboard/AnimalStats.vue'
import BarangayRank from '../components/dashboard/BarangayRank.vue'
import BookingsStrip from '../components/dashboard/BookingsStrip.vue'
import EventsCard from '../components/dashboard/EventsCard.vue'
import KpiCards from '../components/dashboard/KpiCards.vue'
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
  recordCount,
  upcomingBookings,
  events,
  walkIns,
  walkInsByDay,
  animalStats,
  barangayRanking,
  stockItems,
  stockAttention,
  kpis,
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
  return `${periodLabel} · ${recordCount.value.toLocaleString()} records`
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
#dsh.dashboard-page{display:flex;flex-direction:column;width:100%;height:100%;min-height:0;margin-right:0;overflow:hidden;padding:10px 0;background:transparent}
#dsh h1,#dsh h2,#dsh h3{margin:0}
#dsh button:focus-visible,#dsh input:focus-visible{outline:2px solid var(--g);outline-offset:2px}
#dsh .dashboard-head{display:flex;flex-wrap:wrap;gap:12px 20px;align-items:flex-start;justify-content:space-between}
#dsh .dashboard-head h1{font-size:40px;line-height:1.05;color:var(--g);font-weight:800;letter-spacing:-.025em}
#dsh .dashboard-head p{margin:10px 0 0;font-size:13px;color:var(--mut)}
#dsh .hd-r{display:flex;flex-wrap:wrap;gap:30px;align-items:center;margin-left:auto}
#dsh .clk{text-align:right;font-family:Figtree,Poppins,system-ui,sans-serif;line-height:1.18;white-space:nowrap;flex:none;transform:translateY(-12px)}
#dsh .clk-t{font-size:32px;font-weight:800;color:var(--g);letter-spacing:.01em;font-variant-numeric:tabular-nums;min-width:8.6ch}
#dsh .clk-d{font-size:13px;font-weight:500;color:#66756c;margin-top:2px}
#dsh .clk-l{display:flex;align-items:center;justify-content:flex-end;gap:5px;font-size:12px;color:#66756c;margin-top:1px}
#dsh .clk-l i{width:9px;height:9px;border-radius:50%;background:#1f9d55;flex:none}
#dsh .clk-l b{font-weight:700;color:var(--g)}
#dsh .clk-l em{font-style:normal;font-weight:600;color:#1b2a21}
#dsh .period-select{position:relative;display:block;width:132px;height:40px}
#dsh .period-select:before{content:"";position:absolute;left:-16px;top:-5px;height:50px;border-left:1px solid #d5e0d9}
#dsh .period-select:after{content:"";position:absolute;right:15px;top:16px;width:6px;height:6px;border-right:1.5px solid #136c3a;border-bottom:1.5px solid #136c3a;transform:rotate(45deg);pointer-events:none}
#dsh .period-select select{width:100%;height:100%;appearance:none;padding:0 38px 0 17px;border:1px solid #74b28d;border-radius:13px;background:#e8f4ec;color:#136c3a;font:600 13px Figtree,Poppins,system-ui,sans-serif;cursor:pointer}
#dsh .period-select select:hover{border-color:#136c3a;background:#edf7f0}
#dsh .period-select select:focus-visible{outline:2px solid #136c3a;outline-offset:2px}
#dsh .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
#dsh .custom-range{display:flex;justify-content:flex-end;align-items:center;gap:7px;margin-top:8px;color:var(--mut);font-size:12px}
#dsh .custom-range input{padding:5px 8px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--ink);font:inherit}
#dsh main{display:grid;grid-template-columns:minmax(0,1fr);grid-template-rows:minmax(160px,.63fr) minmax(0,1.37fr);gap:10px;flex:1;min-height:0;margin-top:4px}
#dsh main>*{min-width:0}
#dsh .mid-dashboard{display:grid;grid-template-columns:minmax(0,3.2fr) minmax(0,1fr);gap:12px;min-width:0}
#dsh .dashboard-maincol{display:grid;grid-template-rows:minmax(100px,.4fr) minmax(0,1fr);gap:10px;min-width:0;min-height:0}
#dsh .insights-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;min-width:0}
#dsh .dashboard-sidecol{display:grid;grid-template-rows:minmax(180px,.9fr) minmax(0,1fr);gap:10px;width:100%;height:100%;min-width:0;min-height:0}
#dsh .dashboard-sidecol>*{min-height:0}
#dsh .kpis .k{min-height:0;padding:14px 14px 10px}
#dsh .ld{position:fixed;inset:0;background:rgba(255,255,255,.7);display:grid;place-items:center;z-index:3000;font-weight:600;color:var(--g);pointer-events:none}
#dsh .load-error{margin-top:12px;padding:10px 14px;border:1px solid #f0c3bf;border-radius:10px;background:#fdecea;color:#8f1a13;font-size:13px}
#dsh .empty{color:var(--mut);padding:24px;text-align:center}
@media(max-width:1100px){#dsh.dashboard-page{height:auto;min-height:100%;overflow:visible;padding:0 0 10px}#dsh .dashboard-head{align-items:center}#dsh .dashboard-head p{margin:7px 0 0}#dsh .clk{transform:none}#dsh main{flex:none;grid-template-rows:auto;margin-top:10px}#dsh .mid-dashboard{grid-template-columns:minmax(0,1fr)}#dsh .dashboard-maincol{grid-template-rows:120px minmax(220px,auto)}#dsh .dashboard-sidecol{grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:auto;height:auto}}
@media(max-width:820px){#dsh.dashboard-page{width:auto;height:auto;min-height:100%;margin-right:0;overflow:visible;padding:0}#dsh main{display:block;flex:none;margin-top:14px}#dsh main>*+*{margin-top:12px}#dsh .dashboard-head{align-items:flex-start}#dsh .dashboard-head h1{font-size:32px}#dsh .hd-r{width:100%;margin-left:0;justify-content:space-between;gap:16px}#dsh .mid-dashboard{grid-template-columns:minmax(0,1fr)}#dsh .dashboard-maincol{grid-template-rows:auto}#dsh .insights-grid,#dsh .dashboard-sidecol{grid-template-columns:1fr;grid-template-rows:auto}#dsh .dashboard-sidecol{height:auto}#dsh .kpis .k{min-height:170px}}
</style>
