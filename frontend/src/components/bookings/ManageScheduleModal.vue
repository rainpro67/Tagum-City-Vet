<template>
  <AppModal
    :model-value="modelValue"
    title="Manage Schedule"
    subtitle="Every time slot is off by default, so clients see no available appointments (locked). Turn on only the hours clients may book."
    width="660px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div class="schedule-content">
      <div class="schedule-date-row">
        <q-btn
          flat
          round
          dense
          icon="chevron_left"
          aria-label="Previous day"
          @click="moveDate(-1)"
        />
        <q-input
          v-model="selectedDate"
          outlined
          dense
          type="date"
          aria-label="Schedule date"
          class="schedule-date"
        />
        <q-btn
          flat
          round
          dense
          icon="chevron_right"
          aria-label="Next day"
          @click="moveDate(1)"
        />
      </div>

      <div class="schedule-summary">
        <strong
          >{{ activeHours.length }} of {{ OFFICE_INFO.slotHours.length }} hours
          open · {{ OFFICE_INFO.hours }}</strong
        >
        <q-btn
          flat
          dense
          no-caps
          color="primary"
          label="Turn all on"
          @click="openAll"
        />
      </div>

      <div class="schedule-period-label">Morning</div>
      <div class="schedule-slots">
        <div
          v-for="hour in morningHours"
          :key="hour"
          :class="['schedule-slot', { 'is-open': activeHours.includes(hour) }]"
        >
          <div class="schedule-lock"
            ><q-icon
              :name="activeHours.includes(hour) ? 'event_available' : 'lock'"
          /></div>
          <div class="schedule-slot-copy">
            <strong>{{ formatHourRange(hour) }}</strong>
            <span>{{ slotMessage(hour) }}</span>
          </div>
          <span class="schedule-toggle-label">{{
            activeHours.includes(hour) ? 'On' : 'Off'
          }}</span>
          <q-toggle
            :model-value="activeHours.includes(hour)"
            color="positive"
            @update:model-value="toggleHour(hour)"
          />
        </div>
      </div>

      <div class="schedule-lunch"
        >Lunch break · 11:00 AM – 1:00 PM · no bookings</div
      >

      <div class="schedule-period-label">Afternoon</div>
      <div class="schedule-slots">
        <div
          v-for="hour in afternoonHours"
          :key="hour"
          :class="['schedule-slot', { 'is-open': activeHours.includes(hour) }]"
        >
          <div class="schedule-lock"
            ><q-icon
              :name="activeHours.includes(hour) ? 'event_available' : 'lock'"
          /></div>
          <div class="schedule-slot-copy">
            <strong>{{ formatHourRange(hour) }}</strong>
            <span>{{ slotMessage(hour) }}</span>
          </div>
          <span class="schedule-toggle-label">{{
            activeHours.includes(hour) ? 'On' : 'Off'
          }}</span>
          <q-toggle
            :model-value="activeHours.includes(hour)"
            color="positive"
            @update:model-value="toggleHour(hour)"
          />
        </div>
      </div>
    </div>

    <template #footer>
      <q-btn
        outline
        no-caps
        color="primary"
        label="Cancel"
        @click="emit('update:modelValue', false)"
      />
      <q-btn
        unelevated
        no-caps
        color="primary"
        label="Save changes"
        :loading="saving"
        @click="saveDay"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import { OFFICE_INFO } from '@/config/constants'
import { formatHourRange, toIsoDate } from '@/utils/formatters'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  scheduleMap: { type: Object, default: () => ({}) },
  bookings: { type: Array, default: () => [] },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue', 'save'])

function todayDate() {
  return toIsoDate()
}

const selectedDate = ref(todayDate())
const activeHours = ref([])
const morningHours = computed(() =>
  OFFICE_INFO.slotHours.filter(hour => hour < 12)
)
const afternoonHours = computed(() =>
  OFFICE_INFO.slotHours.filter(hour => hour >= 12)
)

watch(
  () => props.modelValue,
  open => {
    if (open) selectedDate.value = todayDate()
  }
)

watch(
  () => [selectedDate.value, props.scheduleMap],
  () => {
    const saved = props.scheduleMap[selectedDate.value]
    activeHours.value = Array.isArray(saved) ? saved.map(Number) : []
  },
  { immediate: true }
)

function countBookings(hour) {
  return props.bookings.filter(
    booking =>
      booking.date === selectedDate.value &&
      Number(booking.hour) === hour &&
      !['Cancelled', 'Rejected'].includes(booking.status)
  ).length
}

function slotMessage(hour) {
  const count = countBookings(hour)
  if (activeHours.value.includes(hour)) {
    return count
      ? `Open · ${count} booking${count === 1 ? '' : 's'} scheduled`
      : 'Open · clients can book this hour'
  }
  return count
    ? `Locked · clients can't book this hour · ${count} booking${count === 1 ? '' : 's'} already on file`
    : "Locked · clients can't book this hour"
}

function toggleHour(hour) {
  activeHours.value = activeHours.value.includes(hour)
    ? activeHours.value.filter(value => value !== hour)
    : [...activeHours.value, hour].sort((a, b) => a - b)
}

function openAll() {
  activeHours.value = [...OFFICE_INFO.slotHours]
}

function moveDate(offset) {
  const date = new Date(`${selectedDate.value}T00:00:00`)
  date.setDate(date.getDate() + offset)
  selectedDate.value = toIsoDate(date)
}

function saveDay() {
  emit('save', { date: selectedDate.value, hours: activeHours.value })
}
</script>

<style scoped lang="scss">
$green: #11703f;
$green-dark: #0f4d2e;
$line: #b9d1c1;
$muted: #4a6354;

.schedule-content {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.schedule-date-row {
  display: grid;
  grid-template-columns: 36px minmax(0, 1fr) 36px;
  align-items: center;
  gap: 8px;
}

.schedule-date {
  width: 100%;
}

.schedule-date :deep(.q-field__control) {
  border-radius: 12px;
}

.schedule-summary {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  color: $green-dark;
}

.schedule-summary strong {
  font-size: 14px;
}

.schedule-period-label {
  margin-top: 4px;
  color: $muted;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
}

.schedule-slots {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.schedule-slot {
  display: flex;
  min-height: 66px;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border: 1.5px solid $line;
  border-radius: 16px;
  background: #f0f2f1;
  color: #78877f;
}

.schedule-slot.is-open {
  background: #edf7ef;
  color: $green-dark;
}

.schedule-lock {
  display: grid;
  width: 36px;
  height: 36px;
  flex: 0 0 36px;
  place-items: center;
  border-radius: 50%;
  background: #e3e8e5;
  color: #7a8a82;
}

.schedule-slot.is-open .schedule-lock {
  background: #d7eddd;
  color: $green;
}

.schedule-slot-copy {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
}

.schedule-slot-copy strong {
  font-size: 16px;
}

.schedule-slot-copy span {
  color: $muted;
  font-size: 12px;
}

.schedule-toggle-label {
  color: $muted;
  font-size: 12px;
  font-weight: 700;
}

.schedule-lunch {
  padding: 15px 10px;
  border: 1.5px dashed $line;
  border-radius: 16px;
  color: $muted;
  font-size: 13px;
  font-weight: 700;
  text-align: center;
}

@media (max-width: 520px) {
  .schedule-summary {
    align-items: flex-start;
    flex-direction: column;
  }

  .schedule-slot {
    gap: 8px;
    padding: 8px;
  }

  .schedule-toggle-label {
    display: none;
  }

  .schedule-slot-copy strong {
    font-size: 14px;
  }
}
</style>
