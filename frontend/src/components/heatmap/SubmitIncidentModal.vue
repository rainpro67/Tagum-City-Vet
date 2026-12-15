<template>
  <AppModal
    :model-value="modelValue"
    title="Report Field Incident"
    subtitle="Submit a veterinary incident pinned to a Tagum City barangay"
    max-width="540px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <q-form
      id="map-inc-form"
      class="q-gutter-sm"
      @submit.prevent="handleSubmit"
    >
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-select

            use-input
            v-model="form.type"
            outlined
            dense
            emit-value
            map-options
            label="Incident type"
            :options="typeOptions"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-select

            use-input
            v-model="form.animal"
            outlined
            dense
            label="Animal involved"
            :options="[
              'Dog',
              'Cat',
              'Pig',
              'Cattle',
              'Goat',
              'Carabao',
              'Other'
            ]"
          />
        </div>
      </div>

      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-select

            use-input
            v-model="form.barangay"
            outlined
            dense
            label="Barangay (Tagum City)"
            :options="BARANGAY_NAMES"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.purok"
            outlined
            dense
            label="Purok"
            placeholder="e.g. Purok 3"
          />
        </div>
      </div>

      <q-input
        v-model="form.landmark"
        outlined
        dense
        label="Nearest landmark"
        placeholder="e.g. Near Barangay Hall or Elementary School"
      />

      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.name"
            outlined
            dense
            label="Reporter name"
            placeholder="Full name or Anonymous"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.contact"
            outlined
            dense
            label="Contact number"
            placeholder="0917 000 0000"
          />
        </div>
      </div>

      <q-input
        v-model="form.details"
        outlined
        dense
        type="textarea"
        rows="3"
        label="What happened?"
        :rules="[v => !!v?.trim() || 'Details are required']"
      />
    </q-form>

    <template #actions>
      <q-btn
        flat
        no-caps
        color="grey-7"
        label="Cancel"
        @click="emit('update:modelValue', false)"
      />
      <q-btn
        type="submit"
        form="map-inc-form"
        color="primary"
        unelevated
        no-caps
        :loading="saving"
        label="Submit incident"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { reactive, ref, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import { BARANGAY_NAMES, INCIDENT_TYPES } from '@/config/constants'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  initialBarangay: { type: String, default: 'Apokon' },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue', 'submit'])

const typeOptions = INCIDENT_TYPES.map(t => ({ label: t.label, value: t.key }))

const form = reactive({
  type: 'stray',
  animal: 'Dog',
  barangay: props.initialBarangay || 'Apokon',
  purok: '',
  landmark: '',
  name: '',
  contact: '',
  details: ''
})

watch(
  () => [props.modelValue, props.initialBarangay],
  ([open, brgy]) => {
    if (open) {
      form.barangay = brgy || 'Apokon'
    }
  }
)

function handleSubmit() {
  if (!form.details.trim()) return
  const tMeta =
    INCIDENT_TYPES.find(t => t.key === form.type) || INCIDENT_TYPES[0]
  emit('submit', {
    ...form,
    typeIndex: tMeta.index,
    name: form.name.trim() || 'Anonymous'
  })
}
</script>
