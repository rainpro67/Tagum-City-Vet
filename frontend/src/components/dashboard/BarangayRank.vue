<template>
  <section id="rkh" class="rank">
    <div class="rh">
      <h2>Barangays with least attention</h2>
      <div class="rank-controls" role="group" aria-label="Barangay ranking order">
        <button type="button" class="rank-sort" aria-label="Change ranking order" @click="toggleSort">↕</button>
        <button type="button" :class="{ on: sort === 'least' }" @click="sort = 'least'">Barangays</button>
        <button type="button" :class="{ on: sort === 'recent' }" @click="sort = 'recent'">Recent</button>
      </div>
    </div>
    <div v-if="orderedRows.length" class="rank-list">
      <div v-for="(row, index) in orderedRows" :key="row.name" class="row">
        <span class="n">{{ index + 1 }}</span>
        <div>
          {{ row.name }}
          <s><u :style="{ width: `${barWidth(row.value)}%` }"></u></s>
        </div>
        <b>{{ Number(row.value).toLocaleString() }}</b>
      </div>
    </div>
    <p v-else class="empty">No records in this period.</p>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  rows: { type: Array, default: () => [] },
})

const sort = ref('least')
const max = computed(() => Math.max(1, ...props.rows.map((row) => Number(row.value) || 0)))
const orderedRows = computed(() => props.rows.slice().sort((a, b) => (
  sort.value === 'least'
    ? a.value - b.value || a.name.localeCompare(b.name)
    : b.value - a.value || a.name.localeCompare(b.name)
)))

function barWidth(value) {
  return Math.max(1, (Number(value) / max.value) * 100)
}

function toggleSort() {
  sort.value = sort.value === 'least' ? 'recent' : 'least'
}
</script>

<style scoped>
.rank{display:flex;flex-direction:column;min-width:0;min-height:0;padding:14px 16px;background:#fff;border:1px solid #e1eae4;border-radius:20px;box-shadow:0 2px 8px rgba(20,60,35,.05)}
.rh{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px}
.rh h2{margin:0;font-size:14px;line-height:1.2;font-weight:700;white-space:nowrap}
.rank-controls{display:flex;align-items:center;gap:4px;padding:3px;border:1px solid #e0e8e3;border-radius:10px}
.rank-controls button{height:25px;padding:0 9px;border:0;border-radius:7px;background:transparent;color:#66756c;font:600 10px Figtree,Poppins,system-ui,sans-serif;cursor:pointer;transition:background-color .15s ease,color .15s ease}
.rank-controls button.on,.rank-controls button.rank-sort{background:#136c3a;color:#fff}
.rank-controls button.rank-sort{width:25px;padding:0;font-size:14px}
.rank-controls button:focus-visible{outline:2px solid #136c3a;outline-offset:2px}
.rank-list{min-height:0;max-height:286px;overflow-x:hidden;overflow-y:auto}
.row{display:grid;grid-template-columns:18px minmax(0,1fr) 36px;gap:6px;align-items:center;padding:7px 4px;border-top:1px solid #e0e8e3;border-radius:10px;font-size:12px;color:#6b7a70}
.row:hover{background:#f1f7f3}
.row s{display:block;height:6px;border-radius:3px;background:#e8f0ea;margin-top:3px;overflow:hidden}
.row u{display:block;height:100%;background:#136c3a;text-decoration:none}
.row b{text-align:right;min-width:0;font-variant-numeric:tabular-nums}
.row .n{color:#66756c;font-size:11px}
.empty{color:#66756c;padding:24px;text-align:center;margin:0}
</style>
