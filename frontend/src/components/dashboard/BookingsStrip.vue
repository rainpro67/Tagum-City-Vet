<template>
  <section class="bkr" aria-label="Walk-ins and next appointments">
    <article class="bkx bkx-c">
      <i class="bkx-i" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M14 4h4.5A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5H14" /><path d="M4 12h11M11 8l4 4-4 4" /></svg>
      </i>
      <div class="bkx-m">
        <span>Walk-ins</span>
        <b>{{ Number(walkIns || 0).toLocaleString() }}</b>
        <small class="bkx-d">Recorded in the selected period</small>
      </div>
      <div class="bkx-wk">
        <div class="wk-b">
          <div v-for="day in walkInsByDay" :key="day.label" :class="{ t: day.active }">
            <p><u :style="{ height: `${barHeight(day.value)}px` }"></u></p>
            <s>{{ day.label }}</s>
          </div>
        </div>
      </div>
    </article>

    <article class="bkx bkx-s">
      <div class="sch-h">
        <h3>Next appointments</h3>
        <span v-if="upcomingAppointments.length" class="sch-n">{{ upcomingAppointments.length }} upcoming</span>
        <button type="button" class="sch-all" @click="router.push('/bookings')">See all →</button>
      </div>
      <div v-for="booking in upcomingAppointments.slice(0, 3)" :key="booking.id" class="sch-r">
        <span class="sch-t"><b>{{ booking.time || booking.time_slot || '—' }}</b><em>{{ booking.dateLabel }}</em></span>
        <strong :title="booking.clientName">{{ booking.clientName }}</strong>
        <span class="sch-a" :title="booking.service">{{ booking.service }}</span>
        <span class="sch-b">{{ booking.place }}</span>
      </div>
      <div v-if="!upcomingAppointments.length" class="sch-e">No upcoming appointments.</div>
    </article>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'

const props = defineProps({
  walkIns: { type: Number, default: 0 },
  walkInsByDay: { type: Array, default: () => [] },
  appointments: { type: Array, default: () => [] },
})

const router = useRouter()
const upcomingAppointments = computed(() => props.appointments
  .map((booking) => ({
    ...booking,
    clientName: booking.clientName || booking.client?.name || booking.name || 'Client',
    service: booking.service || booking.service_name || 'Appointment',
    place: booking.place || booking.visit_place || booking.barangay || '',
    dateLabel: booking.date_label || booking.booking_date || booking.date || 'Upcoming',
    time: booking.time || booking.time_slot,
  })))

function barHeight(value) {
  const max = Math.max(1, ...props.walkInsByDay.map((day) => Number(day.value) || 0))
  return Math.max(5, (Number(value) / max) * 46)
}
</script>

<style scoped>
.bkr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;min-width:0}
.bkx{display:flex;align-items:center;gap:14px;background:#fff;border:1px solid #e1eae4;border-top:4px solid #136c3a;border-radius:20px;padding:12px;box-shadow:0 2px 8px rgba(20,60,35,.05);min-width:0;min-height:0;font-family:Figtree,Poppins,system-ui,sans-serif}
.bkx-i{flex:none;width:48px;height:48px;border-radius:14px;background:#e6f2ea;color:#136c3a;display:grid;place-items:center;font-style:normal}
.bkx-i svg{width:28px;height:28px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.bkx-m{flex:1;min-width:0}
.bkx-m span{display:block;font-size:16px;white-space:nowrap;font-weight:500;line-height:1.25;color:#4a5a50}
.bkx-m b{display:block;font-size:30px;font-weight:800;line-height:1.1;color:#136c3a}
.bkx-m small{display:block;font-size:14px;color:#55655b;line-height:1.3}
.bkx-wk{flex:0 0 44%;min-width:0;align-self:stretch;display:flex;align-items:flex-end;padding-left:14px;border-left:1.5px dashed #d8e4dc}
.wk-b{display:flex;align-items:flex-end;gap:3px;width:100%}
.wk-b>div{flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;gap:6px}
.wk-b p{margin:0;width:100%;height:54px;display:flex;align-items:flex-end;justify-content:center}
.wk-b u{display:block;width:100%;max-width:22px;border-radius:5px;background:#cfe4d6;text-decoration:none}
.wk-b s{text-decoration:none;font-size:10px;font-weight:500;line-height:1;color:#8a998f;white-space:nowrap}
.wk-b .t u{background:#136c3a}
.wk-b .t s{font-size:11px;font-weight:800;color:#14231a}
.bkx.bkx-s{flex-direction:column;align-items:stretch;justify-content:center;gap:4px;padding:8px 16px}
.sch-h{display:flex;align-items:center;gap:10px;min-width:0}
.sch-h h3{margin:0;font-size:16.5px;line-height:1.2;font-weight:700;color:#14231a;white-space:nowrap}
.sch-n{font-size:12.5px;font-weight:600;padding:3px 12px;border-radius:99px;background:#e6f2ea;color:#136c3a;white-space:nowrap}
.sch-all{display:inline-flex;align-items:center;justify-content:center;min-height:28px;margin-left:auto;border:1.5px solid #136c3a;background:#fff;color:#136c3a;border-radius:10px;padding:4px 12px;font:700 13px Figtree,Poppins,system-ui,sans-serif;cursor:pointer;white-space:nowrap;transition:background-color .15s ease,color .15s ease}
.sch-all:hover{background:#136c3a;color:#fff}
.sch-all:focus-visible{outline:2px solid #136c3a;outline-offset:2px}
.sch-r{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr) minmax(0,1.2fr) minmax(0,.8fr);align-items:center;gap:8px;padding:0 10px;border-radius:10px;background:#f1f7f3;height:26px;min-width:0}
.sch-t{display:flex;align-items:baseline;gap:4px;line-height:1.15;white-space:nowrap;overflow:hidden;min-width:0}
.sch-t b{font-size:12px;font-weight:800;color:#136c3a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
.sch-t em{font-style:normal;font-size:11px;font-weight:600;color:#66756c;overflow:hidden;text-overflow:ellipsis}
.sch-r strong{font-size:12px;font-weight:700;color:#14231a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
.sch-a{font-size:11px;color:#55655b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
.sch-b{font-size:10px;color:#55655b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
.sch-e{padding:18px 0;text-align:center;font-size:14px;color:#66756c}
@media(max-width:1100px){.bkr{grid-template-columns:1fr}.bkx.bkx-s{min-height:150px}}
@media(max-width:640px){.bkx{padding:12px;gap:10px}.bkx-wk{display:none}.sch-r{grid-template-columns:100px minmax(0,1fr)}.sch-a{display:none}}
</style>
