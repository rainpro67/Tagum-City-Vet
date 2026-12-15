<template>
  <div class="kx" :class="{ 'kx-r': danger }">
    <div class="kx-t">
      <div class="kx-i">
        <q-icon :name="icon" size="26px" />
      </div>
      <div class="kx-m">
        <span>{{ label }}</span>
        <b>{{ formattedValue }}</b>
        <em v-if="hint">{{ hint }}</em>
      </div>
    </div>

    <button
      v-if="waiting > 0"
      type="button"
      class="kx-w"
      :aria-label="`Review ${waiting} booking${waiting > 1 ? 's' : ''} waiting for approval`"
      @click="$emit('waiting-click')"
    >
      <b>{{ waiting }}</b>
      <span>
        <strong>Waiting for approval</strong>
        <small>{{ waiting > 1 ? 'Need' : 'Needs' }} a yes or no</small>
      </span>
    </button>

    <div v-if="bars.length" class="kx-b">
      <div
        v-for="(bar, i) in bars"
        :key="i"
        :class="{ t: i === bars.length - 1 }"
      >
        <p><u :style="{ height: bar.h + '%' }" /></p>
        <s>{{ bar.label }}</s>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [Number, String], default: 0 },
  hint: { type: String, default: '' },
  icon: { type: String, default: 'analytics' },
  series: { type: Array, default: () => [] }, // last 7 days, oldest first
  labels: { type: Array, default: () => [] }, // e.g. ['F','S','S','M','T','W','Today']
  danger: { type: Boolean, default: false }, // red variant (Incidents)
  waiting: { type: Number, default: 0 } // Bookings: pending count
})
defineEmits(['waiting-click'])

const formattedValue = computed(() =>
  typeof props.value === 'number'
    ? props.value.toLocaleString()
    : String(props.value)
)

const bars = computed(() => {
  if (!props.series.length) return []
  const max = Math.max(...props.series, 1)
  return props.series.map((v, i) => ({
    h: Math.max((v / max) * 100, 8),
    label: props.labels[i] ?? ''
  }))
})
</script>

<style scoped lang="scss">
.kx {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  padding: 18px 18px 12px;
  border-radius: 20px;
  background: #fff;
  box-shadow:
    0 0 0 1px #e1eae4,
    0 2px 8px rgba(20, 60, 35, 0.05);
  overflow: hidden;

  &:hover {
    box-shadow: 0 0 0 2px #136c3a;
  }
}
.kx-t {
  display: flex;
  gap: 16px;
  align-items: flex-start;
  min-width: 0;
}
.kx-i {
  flex: none;
  width: 52px;
  height: 52px;
  border-radius: 14px;
  background: #e6f2ea;
  color: #136c3a;
  display: grid;
  place-items: center;
}
.kx-m {
  flex: 1;
  min-width: 0;
}
.kx-m span {
  display: block;
  font-size: 17px;
  font-weight: 600;
  line-height: 1.2;
  color: #1b2a21;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.kx-m b {
  display: block;
  font-size: 36px;
  font-weight: 800;
  line-height: 1.1;
  margin-top: 2px;
  color: #14231a;
  letter-spacing: -0.01em;
}
.kx-m em {
  display: block;
  font-size: 14.5px;
  font-weight: 600;
  line-height: 1.3;
  margin-top: 6px;
  font-style: normal;
  color: #136c3a;
}

.kx-w {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  margin-top: 14px;
  height: 73px;
  padding: 0 14px;
  border: 1.5px solid #f0c3bf;
  border-radius: 14px;
  background: #fdecea;
  color: #b4231a;
  font-family: inherit;
  text-align: left;
  cursor: pointer;
  transition:
    background 0.15s,
    box-shadow 0.15s;

  &:hover {
    background: #fbdcd8;
    box-shadow: 0 0 0 2px #b4231a;
  }
  > b {
    flex: none;
    font-size: 32px;
    font-weight: 800;
    line-height: 1;
    min-width: 20px;
    text-align: center;
  }
  > span {
    flex: 1;
    min-width: 0;
    display: block;
  }
  strong {
    display: block;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  small {
    display: block;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.3;
    color: #8f3a34;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}

.kx-b {
  display: flex;
  align-items: flex-end;
  gap: 6px;
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1.5px dashed #d8e4dc;

  > div {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
  }
  > div:last-child {
    flex: 1.7;
  }
  p {
    margin: 0;
    width: 100%;
    height: 40px;
    display: flex;
    align-items: flex-end;
    justify-content: center;
  }
  u {
    display: block;
    width: 100%;
    max-width: 22px;
    border-radius: 5px;
    background: #cfe4d6;
    text-decoration: none;
  }
  s {
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    line-height: 1;
    color: #8a998f;
  }
  .t u {
    background: #136c3a;
  }
  .t s {
    font-size: 13px;
    font-weight: 800;
    color: #14231a;
  }
}

/* red variant (Incidents) */
.kx-r .kx-i {
  background: #fdecea;
  color: #b4231a;
}
.kx-r .kx-m b {
  color: #b4231a;
}
.kx-r .kx-b u {
  background: #f6cdca;
}
.kx-r .kx-b .t u {
  background: #b4231a;
}
.kx-r .kx-b .t s {
  color: #b4231a;
}

@media (max-width: 1500px) {
  .kx {
    padding: 16px 14px 11px;
  }
  .kx-t {
    gap: 12px;
  }
  .kx-i {
    width: 46px;
    height: 46px;
  }
  .kx-m b {
    font-size: 32px;
  }
  .kx-m span {
    font-size: 16px;
  }
  .kx-m em {
    font-size: 13.5px;
  }
}
</style>
