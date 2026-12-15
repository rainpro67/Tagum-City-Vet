<template>
  <AppModal
    :model-value="Boolean(incident)"
    title="Ban Incident Reporter"
    :subtitle="
      incident ? `${incident.name} (${incident.contact || 'No contact'})` : ''
    "
    max-width="480px"
    @update:model-value="
      v => {
        if (!v) emit('close')
      }
    "
  >
    <div v-if="incident" class="q-gutter-sm">
      <div class="text-caption vrms-muted">Reason for restriction:</div>
      <div class="row q-gutter-xs">
        <q-chip
          v-for="w in reasons"
          :key="w"
          clickable
          :outline="why !== w"
          color="negative"
          :text-color="why === w ? 'white' : 'negative'"
          @click="why = w"
        >
          {{ w }}
        </q-chip>
      </div>

      <q-select


        use-input
        v-model="durationDays"
        outlined
        dense
        emit-value
        map-options
        label="Ban duration"
        :options="[
          { label: '1 day', value: 1 },
          { label: '3 days', value: 3 },
          { label: '7 days', value: 7 },
          { label: '30 days', value: 30 },
          { label: 'Permanent until lifted', value: 0 }
        ]"
      />

      <q-input
        v-model="note"
        outlined
        dense
        type="textarea"
        rows="2"
        label="Additional note (optional)"
      />
    </div>

    <template #actions>
      <q-btn
        flat
        no-caps
        color="grey-7"
        label="Cancel"
        @click="emit('close')"
      />
      <q-btn
        color="negative"
        unelevated
        no-caps
        :loading="saving"
        label="Confirm ban"
        @click="submitBan"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { ref } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'

const props = defineProps({
  incident: { type: Object, default: null },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['close', 'submit'])

const reasons = [
  'Fake or prank',
  'Repeated false reports',
  'Wrong or unclear info',
  'Abusive or inappropriate',
  'Other'
]

const why = ref(reasons[0])
const durationDays = ref(7)
const note = ref('')

function submitBan() {
  if (!props.incident) return
  let until = null
  if (durationDays.value > 0) {
    const d = new Date('2026-12-10T00:00:00')
    d.setDate(d.getDate() + durationDays.value)
    until = d.toISOString().slice(0, 10)
  }
  emit('submit', {
    contact: props.incident.contact || props.incident.name,
    name: props.incident.name,
    why: why.value,
    note: note.value.trim(),
    until
  })
}
</script>
