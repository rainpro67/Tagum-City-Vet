<template>
  <span class="sp" :class="`sp--${resolvedTone}`">
    <i v-if="dot" class="sp-dot" />
    {{ text }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

/**
 * Status pill.
 * Preferred:  <StatusPill :status="row.status" />   (tone is picked for you)
 * Still works: <StatusPill label="Custom" tone="good" dot />
 */
const props = defineProps({
  status: { type: String, default: '' },
  label: { type: String, default: '' },
  tone: { type: String, default: '' }, // good | warn | bad | info | accent | neutral | solid
  dot: { type: Boolean, default: false }
})

// status text (lowercase) -> tone
const TONES = {
  // green
  active: 'good',
  approved: 'good',
  published: 'good',
  good: 'good',
  healthy: 'good',
  resolved: 'good',
  verified: 'good',
  confirmed: 'good',
  // yellow
  pending: 'warn',
  'in progress': 'warn',
  acknowledged: 'warn',
  'low stock': 'warn',
  'expiring soon': 'warn',
  // blue
  new: 'info',
  received: 'info',
  'new / received': 'info',
  // red
  banned: 'bad',
  expired: 'bad',
  duplicate: 'neutral',
  // gray
  completed: 'neutral',
  cancelled: 'neutral',
  canceled: 'neutral',
  rejected: 'neutral',
  disabled: 'neutral',
  inactive: 'neutral',
  'non-active': 'neutral',
  disposed: 'neutral',
  closed: 'neutral'
}

const text = computed(() => props.label || props.status || '—')

const resolvedTone = computed(() => {
  if (props.tone) return props.tone === 'accent' ? 'info' : props.tone
  return (
    TONES[
      String(props.status || props.label)
        .trim()
        .toLowerCase()
    ] || 'neutral'
  )
})
</script>

<style scoped lang="scss">
.sp {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 14px;
  border-radius: 999px;
  font-size: 12.5px;
  font-weight: 600;
  line-height: 1.4;
  white-space: nowrap;
  background: #e4e8e5;
  color: #555f59;
}
.sp-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}
.sp--good {
  background: #cfe9d8;
  color: #136c3a;
}
.sp--warn {
  background: #fdf0c4;
  color: #7a5200;
}
.sp--bad {
  background: #fdecea;
  color: #b4231a;
}
.sp--info {
  background: #dde8f5;
  color: #3d5a80;
}
.sp--solid {
  background: #0e5230;
  color: #fff;
}
.sp--neutral {
  background: #e4e8e5;
  color: #555f59;
}
</style>
