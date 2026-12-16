<template>
  <section class="stock-card" aria-label="Stock summary">
    <header class="stock-head">
      <h2>Stocks</h2>
      <span class="attention">{{ attention }} need attention</span>
    </header>
    <div class="stock-label">AVAILABLE MEDICINES</div>
    <div v-if="items.length" class="stock-list">
      <div v-for="item in items.slice(0, 4)" :key="item.name" class="stock-row">
        <span>{{ item.name }}</span>
        <b>{{ Number(item.count).toLocaleString() }}</b>
      </div>
    </div>
    <p v-else class="stock-empty">No stock summary available.</p>
  </section>
</template>

<script setup>
defineProps({
  items: { type: Array, default: () => [] },
  attention: { type: Number, default: 0 },
})
</script>

<style scoped>
.stock-card{height:100%;min-width:0;overflow:auto;padding:10px 14px;background:#fff;border:1px solid #e1eae4;border-radius:20px;box-shadow:0 2px 8px rgba(20,60,35,.05);font-family:Figtree,Poppins,system-ui,sans-serif}
.stock-head{display:flex;align-items:center;gap:10px;min-width:0}
.stock-head h2{margin:0;font-size:16px;line-height:1.2;font-weight:700;color:#17261d}
.attention{padding:3px 10px;border:1px solid #f5ceca;border-radius:999px;background:#fff1f0;color:#b4231a;font-size:11px;font-weight:600;white-space:nowrap}
.stock-label{margin:10px 0 4px;text-align:right;font-size:9px;font-weight:600;letter-spacing:.08em;color:#66756c}
.stock-list{display:grid}
.stock-row{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:25px;border-top:1px solid #e5ece7;color:#17261d;font-size:12px;font-weight:600}
.stock-row b{font-size:12px;font-variant-numeric:tabular-nums}
.stock-empty{margin:12px 0;color:#66756c;font-size:12px;text-align:center}
</style>
