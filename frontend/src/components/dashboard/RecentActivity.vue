<template>
  <section class="card recent-card">
    <header class="section-head">
      <h2>Recent activity</h2>
      <span>{{ records.length }} records</span>
    </header>
    <div v-if="records.length" class="recent-list">
      <article v-for="record in records" :key="record.id" class="rl">
        <b>{{ record.clientName }}</b>
        <em>{{ formatDate(record.date) }}</em>
        <span><i class="pill" :class="`c-${record.category}`">{{ categoryName(record.category) }}</i> {{ record.barangay }} · {{ record.species }} ×{{ record.quantity }}</span>
        <em>{{ record.treatment }}</em>
      </article>
    </div>
    <p v-else class="empty">No records in this period.</p>
  </section>
</template>

<script setup>
defineProps({
  records: { type: Array, default: () => [] },
})

function formatDate(value) {
  const date = new Date(`${value}T00:00:00`)
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

function categoryName(category) {
  return ({ v: 'Vaccination', l: 'Livestock', c: 'Castration' })[category] || 'Service'
}
</script>

<style scoped>
.card{background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(20,60,35,.08),0 0 0 1px #e0e8e3;padding:14px 18px}
.section-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:8px}
.section-head h2{font-size:15px;line-height:1.2;margin:0;font-weight:600}
.section-head span{font-size:11px;color:#66756c}
.recent-list{max-height:300px;overflow:auto}
.rl{display:grid;grid-template-columns:minmax(100px,1fr) auto;gap:2px 12px;padding:9px 4px;border-top:1px solid #e0e8e3;font-size:12px}
.rl b{font-weight:600}
.rl em{font-style:normal;font-size:11px;color:#66756c;text-align:right}
.rl span{color:#66756c;font-size:11px}
.pill{display:inline-block;border-radius:20px;padding:1px 8px;font-size:10px;font-weight:600;color:#fff;background:#136c3a;font-style:normal}
.pill.c-l{background:#e08a1e}
.pill.c-c{background:#7c3aed}
.empty{color:#66756c;padding:24px;text-align:center;margin:0}
</style>
