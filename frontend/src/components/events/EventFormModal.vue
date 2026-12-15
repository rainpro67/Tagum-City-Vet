<template>
  <AppModal
    :model-value="modelValue"
    :title="eventItem ? 'Edit Event' : 'New Event'"
    :subtitle="
      eventItem
        ? 'Change what you need, then save.'
        : 'Fill in every box. Clients will not see this event until you press Start.'
    "
    width="700px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <q-form
      ref="formRef"
      id="event-form"
      class="event-form q-gutter-sm"
      @submit.prevent="submitForm"
    >
      <q-input
        v-model="form.name"
        outlined
        dense
        label="Event name *"
        placeholder="e.g. Free Vaccination"
        :rules="[requiredRule]"
      />

      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-select
            v-model="form.type"
            outlined
            dense
            use-input
            label="Event type *"
            :options="eventTypes"
            :rules="[requiredRule]"
            @update:model-value="onTypeChange"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.date"
            outlined
            dense
            type="date"
            label="Date *"
            :min="today"
            :rules="[requiredRule, dateRule]"
          />
        </div>
      </div>

      <q-input
        v-model="form.location"
        outlined
        dense
        label="Location *"
        placeholder="e.g. Tagum City Hall"
        :rules="[requiredRule]"
      />

      <div class="row q-col-gutter-sm">
        <div class="col-6 col-sm-6">
          <q-input
            v-model="form.startTime"
            outlined
            dense
            type="time"
            label="Start time *"
            :rules="[requiredRule]"
          />
        </div>
        <div class="col-6 col-sm-6">
          <q-input
            v-model="form.endTime"
            outlined
            dense
            type="time"
            label="End time *"
            :rules="[requiredRule]"
          />
        </div>
      </div>

      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-input
            v-model.number="form.maxRegistrants"
            outlined
            dense
            type="number"
            min="1"
            step="1"
            label="Max registrants *"
            :rules="[requiredRule, capacityRule]"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.veterinarian"
            outlined
            dense
            label="Veterinarian *"
            placeholder="e.g. Dr. Maria Santos"
            :rules="[requiredRule]"
          />
        </div>
      </div>

      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-select
            v-model="form.medicine"
            outlined
            dense
            use-input
            label="Medicine to use *"
            :options="medicineOptions"
            :rules="[requiredRule]"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.lotNo"
            outlined
            dense
            label="Medicine lot no. *"
            placeholder="e.g. VX-2026-014"
            :rules="[requiredRule]"
          />
        </div>
      </div>

      <q-banner v-if="formError" dense rounded class="bg-red-1 text-negative">
        {{ formError }}
      </q-banner>
    </q-form>

    <template #footer>
      <q-btn
        flat
        no-caps
        color="grey-7"
        label="Cancel"
        :disable="saving"
        @click="emit('update:modelValue', false)"
      />
      <q-btn
        type="button"
        color="primary"
        unelevated
        no-caps
        :loading="saving"
        :label="eventItem ? 'Save changes' : 'Save event'"
        @click="submitForm"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'

const MEDICINES = {
  Vaccination: ['Anti-rabies vaccine', 'Distemper vaccine'],
  Deworming: ['Dewormer', 'Ivermectin'],
  Castration: ['Anesthesia', 'Ketamine', 'Tiletamine-zolazepam', 'Lidocaine']
}

const LOT_TYPES = {
  Vaccination: 'Vaccine',
  Deworming: 'Deworming',
  Castration: 'Anesthesia'
}

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  eventItem: { type: Object, default: null },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue', 'submit'])
const formRef = ref(null)
const formError = ref('')
const eventTypes = Object.keys(MEDICINES)
const localDate = new Date()
localDate.setMinutes(localDate.getMinutes() - localDate.getTimezoneOffset())
const today = localDate.toISOString().slice(0, 10)
const form = reactive({
  name: '',
  type: 'Vaccination',
  date: '',
  startTime: '',
  endTime: '',
  location: '',
  maxRegistrants: 100,
  veterinarian: '',
  medicine: MEDICINES.Vaccination[0],
  lotNo: ''
})

const medicineOptions = computed(() => MEDICINES[form.type] || [])
const requiredRule = value =>
  String(value ?? '').trim().length > 0 || 'This field is required'
const dateRule = value =>
  !value || value >= today || 'Pick today or a later date'
const capacityRule = value =>
  (Number.isInteger(Number(value)) && Number(value) >= 1) ||
  'Enter a whole number, 1 or more'

function onTypeChange(type) {
  const medicines = MEDICINES[type] || []
  if (!medicines.includes(form.medicine)) {
    form.medicine = medicines[0] || ''
  }
}

watch(
  () => [props.modelValue, props.eventItem],
  ([open, eventItem]) => {
    if (!open) return
    formError.value = ''
    Object.assign(
      form,
      eventItem
        ? {
            name: eventItem.name || '',
            type: eventItem.type || 'Vaccination',
            date: eventItem.date || '',
            startTime: eventItem.startTime || '',
            endTime: eventItem.endTime || '',
            location: eventItem.location || '',
            maxRegistrants: eventItem.maxRegistrants || 100,
            veterinarian: eventItem.veterinarian || '',
            medicine:
              eventItem.medicine ||
              MEDICINES[eventItem.type || 'Vaccination']?.[0] ||
              '',
            lotNo: eventItem.lotNo || ''
          }
        : {
            name: '',
            type: 'Vaccination',
            date: '',
            startTime: '',
            endTime: '',
            location: '',
            maxRegistrants: 100,
            veterinarian: '',
            medicine: MEDICINES.Vaccination[0],
            lotNo: ''
          }
    )
  },
  { immediate: true }
)

async function submitForm() {
  formError.value = ''
  const valid = await formRef.value?.validate()
  if (!valid) return
  if (form.endTime <= form.startTime) {
    formError.value = 'End time must be later than start time.'
    return
  }

  emit('submit', {
    ...form,
    name: form.name.trim(),
    location: form.location.trim(),
    veterinarian: form.veterinarian.trim(),
    lotNo: form.lotNo.trim(),
    program:
      form.type === 'Deworming'
        ? 'livestock'
        : form.type === 'Castration'
          ? 'castration'
          : 'vaccination',
    lotType: LOT_TYPES[form.type],
    ...(props.eventItem?.barangay ? { barangay: props.eventItem.barangay } : {})
  })
}
</script>
