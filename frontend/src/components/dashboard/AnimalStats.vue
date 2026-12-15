<template>
  <section class="card ty">
    <div class="as-h">
      <h2>Animals Statistics</h2>
      <span class="as-t">{{ total.toLocaleString() }} total</span>
    </div>
    <div class="as-bar"><i :style="{ width: `${petPercent}%` }"></i></div>
    <div class="as-lg">
      <span><i class="p"></i>Pets: {{ petTotal.toLocaleString() }} ({{ petPercent.toFixed(1) }}%)</span>
      <span><i class="l"></i>Livestock: {{ livestockTotal.toLocaleString() }} ({{ livestockPercent.toFixed(1) }}%)</span>
    </div>
    <div class="as-s as-pt"><h3>Pets</h3><em>{{ petTotal.toLocaleString() }} total</em></div>
    <div v-if="pets.length" class="asb p">
      <div v-for="row in pets" :key="row[0]">
        <span>{{ label(row[0]) }}</span><s><u :style="{ width: `${barWidth(row[1], pets)}%` }"></u></s><b>{{ Number(row[1]).toLocaleString() }}</b>
      </div>
    </div>
    <p v-else class="ty-e">No records in this period.</p>
    <div class="as-s as-lv"><h3>Livestock</h3><em>{{ livestockTotal.toLocaleString() }} total</em></div>
    <div v-if="livestock.length" class="asb l">
      <div v-for="row in livestock" :key="row[0]">
        <span>{{ label(row[0]) }}</span><s><u :style="{ width: `${barWidth(row[1], livestock)}%` }"></u></s><b>{{ Number(row[1]).toLocaleString() }}</b>
      </div>
    </div>
    <p v-else class="ty-e">No records in this period.</p>
  </section>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  pets: { type: Array, default: () => [] },
  livestock: { type: Array, default: () => [] },
  petTotal: { type: Number, default: 0 },
  livestockTotal: { type: Number, default: 0 },
})

const total = computed(() => props.petTotal + props.livestockTotal)
const petPercent = computed(() => total.value ? (props.petTotal / total.value) * 100 : 0)
const livestockPercent = computed(() => total.value ? 100 - petPercent.value : 0)

function label(value) {
  return value === 'Dog' || value === 'Cat' ? `${value}s` : value
}

function barWidth(value, rows) {
  return Math.max(1, Number(value) / Math.max(1, ...rows.map((row) => Number(row[1]))) * 100)
}
</script>

<style scoped>
.card{background:#fff;border:1px solid #e1eae4;border-radius:20px;box-shadow:0 2px 8px rgba(20,60,35,.05);padding:14px 16px}
.ty h2{margin:0;font-size:14px;line-height:1.2}
.as-h{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
.as-t{font-size:11px;font-weight:600;color:#136c3a;background:#e4f1e8;border-radius:999px;padding:3px 10px}
.as-bar{height:8px;border-radius:4px;background:#136c3a;overflow:hidden;margin-bottom:6px}
.as-bar i{display:block;height:100%;background:#b4231a}
.as-lg{display:flex;gap:14px;font-size:11px;margin-bottom:10px}
.as-lg i{display:inline-block;width:7px;height:7px;border-radius:50%;margin-right:5px}
.as-lg i.p{background:#e0a800}
.as-lg i.l{background:#136c3a}
.as-s{display:flex;justify-content:space-between;align-items:baseline;margin:10px 0 6px}
.as-s h3{margin:0;font-size:12.5px;line-height:1.2;font-weight:600}
.as-s em{font-style:normal;font-size:11px;font-weight:600;color:#b4231a}
.as-s.as-lv em{color:#136c3a}
.asb{display:grid;gap:7px}
.asb div{display:grid;grid-template-columns:64px minmax(0,1fr) 40px;align-items:center;gap:8px;font-size:11.5px}
.asb s{display:block;height:6px;border-radius:3px;background:#e8f0ea;overflow:hidden}
.asb u{display:block;height:100%;background:#b4231a;text-decoration:none}
.asb.l u{background:#136c3a}
.asb b{text-align:right;font-size:11.5px;font-variant-numeric:tabular-nums}
.ty-e{color:#66756c;font-size:12px;padding:12px 0;text-align:center;margin:0}
.card{box-sizing:border-box}
</style>
