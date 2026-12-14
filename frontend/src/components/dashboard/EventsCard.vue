<template>
  <section class="card evc2" aria-label="Events">
    <header class="section-head">
      <h2>Events</h2>
    </header>
    <div v-if="events.length" class="svc-ev">
      <article v-for="event in events.slice(0, 3)" :key="event.id" class="evr">
        <span class="evp" :class="{ up: isUpcoming(event) }"><i></i>{{ event.status || 'Ongoing' }}</span>
        <div class="evt">
          <strong>{{ event.title || event.name || 'Veterinary event' }}</strong>
          <span>{{ event.location || event.barangay || 'Tagum City' }} · {{ formatEventDate(event.event_date || event.date) }}</span>
        </div>
        <button type="button" class="event-map" disabled aria-disabled="true">Locate on map</button>
      </article>
    </div>
    <p v-else class="empty">No events scheduled.</p>
  </section>
</template>

<script setup>
defineProps({
  events: { type: Array, default: () => [] },
})

function isUpcoming(event) {
  return String(event.status || '').toLowerCase() === 'upcoming'
}

function formatEventDate(value) {
  if (!value) return 'Date to be announced'
  const date = new Date(value)
  return Number.isNaN(date.getTime())
    ? String(value)
    : date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}
</script>

<style scoped>
.card{height:100%;min-height:0;overflow:auto;background:#fff;border:1px solid #e1eae4;border-radius:20px;box-shadow:0 2px 8px rgba(20,60,35,.05);padding:14px 16px}
.section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}
.section-head h2{font-size:15px;line-height:1.2;margin:0;font-weight:700}
.svc-ev{display:grid;gap:8px;min-width:0}
.evr{display:flex;align-items:center;gap:10px;background:#f1f7f3;border:1px solid #e0e8e3;border-left:4px solid #136c3a;border-radius:12px;padding:8px 10px;min-width:0}
.evp{display:inline-flex;align-items:center;gap:6px;flex:none;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;padding:5px 11px;border-radius:20px;background:#e3f3e8;color:#136c3a}
.evp i{width:8px;height:8px;border-radius:50%;background:currentColor}
.evp.up{background:#eef0f7;color:#4a5578}
.evt{min-width:0;flex:1}
.evt strong{display:block;font-size:12px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.evt span{display:block;color:#66756c;font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.event-map{flex:none;padding:5px 9px;border:1px solid #136c3a;border-radius:999px;background:#fff;color:#136c3a;font:600 10px Figtree,Poppins,system-ui,sans-serif}
.event-map:disabled{opacity:1;cursor:not-allowed}
.empty{color:#66756c;padding:24px;text-align:center;margin:0}
</style>
