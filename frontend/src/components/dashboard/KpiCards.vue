<template>
  <section id="kp" class="kpis" aria-label="Key performance indicators">
    <article v-for="item in items" :key="item.label" class="k kx" :class="{ 'kx-r': item.danger }">
      <div class="kx-t">
        <i class="kx-i" aria-hidden="true">
          <svg viewBox="0 0 24 24">
            <template v-if="item.icon === 'paw'">
              <ellipse cx="5.2" cy="11.2" rx="1.9" ry="2.4" />
              <ellipse cx="9.4" cy="6.2" rx="1.9" ry="2.5" />
              <ellipse cx="14.6" cy="6.2" rx="1.9" ry="2.5" />
              <ellipse cx="18.8" cy="11.2" rx="1.9" ry="2.4" />
              <path d="M12 11.5c-3 0-5.6 3.2-5.6 5.7 0 1.7 1.3 2.7 2.9 2.7 1 0 1.8-.5 2.7-.5s1.7.5 2.7.5c1.6 0 2.9-1 2.9-2.7 0-2.5-2.6-5.7-5.6-5.7z" />
            </template>
            <template v-else-if="item.icon === 'book'">
              <rect x="3" y="4.5" width="18" height="16" rx="2.5" />
              <path d="M8 2.5v4M16 2.5v4M3 9.5h18M9 15l2.2 2.2L15.5 13" />
            </template>
            <template v-else-if="item.icon === 'cat'">
              <path d="M5.5 9.5V4.2L9.3 7a8.2 8.2 0 0 1 5.4 0l3.8-2.8v5.3c.9 1.1 1.5 2.4 1.5 3.9 0 3.7-3.4 5.9-8 5.9s-8-2.2-8-5.9c0-1.5.5-2.8 1.5-3.9z" />
              <path d="M9.2 12.6h.01M14.8 12.6h.01M10.8 15.3h2.4L12 16.5z" />
            </template>
            <template v-else-if="item.icon === 'home'">
              <path d="M3.5 10.5 12 4l8.5 6.5V19a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19z" />
              <path d="M9.5 20.5V15h5v5.5" />
            </template>
            <template v-else>
              <path d="M10.3 4.2 2.9 17.5a1.9 1.9 0 0 0 1.7 2.8h14.8a1.9 1.9 0 0 0 1.7-2.8L13.7 4.2a1.9 1.9 0 0 0-3.4 0z" />
              <path d="M12 9.5v4.2M12 16.8h.01" />
            </template>
          </svg>
        </i>
        <div class="kx-m">
          <span>{{ item.label }}</span>
          <b>{{ Number(item.value || 0).toLocaleString() }}</b>
        </div>
      </div>
      <div v-if="item.key === 'bookings'" class="booking-alert">
        <b>{{ Number(item.pending || 0).toLocaleString() }}</b>
        <span><strong>Waiting for approval</strong><small>Need a yes or no</small></span>
      </div>
      <template v-else>
        <div class="kx-b">
          <em :class="item.subtitleTone || (item.danger ? 'dn' : 'up')">{{ item.subtitle }}</em>
        </div>
        <div class="kx-spark" aria-label="Daily activity for the past week">
          <div v-for="day in item.spark" :key="`${item.key}-${day.label}`" :class="{ today: day.active }">
            <p><i :style="{ height: `${barHeight(day.value, item.spark)}px` }"></i></p>
            <span>{{ day.label }}</span>
          </div>
        </div>
      </template>
    </article>
  </section>
</template>

<script setup>
defineProps({
  items: { type: Array, required: true },
})

function barHeight(value, rows) {
  const max = Math.max(1, ...rows.map((day) => Number(day.value) || 0))
  return Math.max(4, (Number(value) / max) * 34)
}
</script>

<style scoped>
.kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}
.k.kx{display:flex;flex-direction:column;align-items:stretch;gap:0;min-height:224px;padding:18px 18px 12px;border:1px solid #e1eae4;border-radius:20px;background:#fff;box-shadow:0 2px 8px rgba(20,60,35,.05);overflow:hidden;font-family:Figtree,Poppins,system-ui,sans-serif}
.k.kx:hover{transform:none;box-shadow:inset 0 0 0 2px #136c3a}
.kx-t{display:flex;gap:12px;align-items:flex-start;min-width:0}
.kx-i{flex:none;width:46px;height:46px;border-radius:14px;background:#e6f2ea;color:#136c3a;display:grid;place-items:center;font-style:normal}
.kx-i svg{width:26px;height:26px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.kx-m{flex:1;min-width:0}
.kx-m span{display:block;font-size:16px;font-weight:600;line-height:1.2;color:#1b2a21;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.kx-m b{display:block;font-size:32px;font-weight:800;line-height:1.05;margin-top:3px;color:#14231a;letter-spacing:-.01em}
.kx-b{display:flex;align-items:flex-end;gap:6px;margin-top:9px;min-height:28px}
.kx-b em{font-style:normal;font-size:12px;font-weight:600;line-height:1.25}
.kx-b .up{color:#136c3a}
.kx-b .dn{color:#b4231a}
.kx-r .kx-i{background:#fdecea;color:#b4231a}
.kx-r .kx-m b{color:#b4231a}
.kx-spark{display:flex;align-items:flex-end;gap:8px;height:58px;margin-top:auto;padding-top:8px;border-top:1px dashed #d8e4dc}
.kx-spark>div{flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;gap:4px}
.kx-spark p{display:flex;align-items:flex-end;justify-content:center;width:100%;height:34px;margin:0}
.kx-spark i{display:block;width:100%;max-width:20px;border-radius:5px;background:#cfe4d6}
.kx-spark span{font-size:10px;line-height:1;color:#8a998f}
.kx-spark .today i{background:#136c3a}
.kx-spark .today span{font-weight:800;color:#14231a}
.kx-r .kx-spark i{background:#f7ceca}
.kx-r .kx-spark .today i{background:#b4231a}
.booking-alert{display:flex;align-items:center;gap:12px;min-height:54px;margin-top:auto;padding:8px 12px;border:1px solid #f5ceca;border-radius:14px;background:#fdecea;color:#b4231a}
.booking-alert>b{font-size:28px;line-height:1;font-weight:800}
.booking-alert strong,.booking-alert small{display:block}
.booking-alert strong{font-size:12px;font-weight:600}
.booking-alert small{font-size:11px}
@media(max-width:1100px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.kpis{grid-template-columns:1fr}}
</style>
