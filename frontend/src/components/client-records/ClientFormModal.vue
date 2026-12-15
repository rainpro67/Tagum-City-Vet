<template>
  <AppModal
    :model-value="modelValue"
    :title="client ? 'Edit Client Record' : 'Register New Client'"
    subtitle="Tagum City resident & animal owner profile"
    max-width="540px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <q-form id="client-form" class="q-gutter-sm" @submit.prevent="submitForm">
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-8">
          <q-input
            v-model="form.name"
            outlined
            dense
            label="Full name"
            :rules="[v => !!v?.trim() || 'Name is required']"
          />
        </div>
        <div class="col-12 col-sm-4">
          <q-select

            use-input
            v-model="form.gender"
            outlined
            dense
            emit-value
            map-options
            label="Sex"
            :options="[
              { label: 'Male', value: 'M' },
              { label: 'Female', value: 'F' }
            ]"
          />
        </div>
      </div>

      <div class="row q-col-gutter-sm">
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.contact"
            outlined
            dense
            label="Contact number"
            placeholder="0917 000 0000"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-input
            v-model="form.dob"
            outlined
            dense
            type="date"
            label="Birthdate"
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
            label="Barangay"
            :options="BARANGAY_NAMES"
          />
        </div>
        <div class="col-12 col-sm-6">
          <q-select

            use-input
            v-model="form.active"
            outlined
            dense
            emit-value
            map-options
            label="Account status"
            :options="[
              { label: 'Active', value: true },
              { label: 'Inactive', value: false }
            ]"
          />
        </div>
      </div>

      <q-input
        v-model="form.address"
        outlined
        dense
        label="Complete street / purok address"
        placeholder="Purok 2, Apokon, Tagum City, Davao del Norte"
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
        form="client-form"
        color="primary"
        unelevated
        no-caps
        :loading="saving"
        :label="client ? 'Save changes' : 'Create client'"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { reactive, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import { BARANGAY_NAMES } from '@/config/constants'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  client: { type: Object, default: null },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue', 'submit'])

const form = reactive({
  name: '',
  gender: 'M',
  contact: '',
  dob: '1990-01-01',
  barangay: 'Apokon',
  address: '',
  active: true
})

watch(
  () => [props.modelValue, props.client],
  ([open, c]) => {
    if (!open) return
    if (c) {
      form.name = c.name || ''
      form.gender = c.gender || 'M'
      form.contact = c.contact || ''
      form.dob = c.dob || '1990-01-01'
      form.barangay = c.barangay || 'Apokon'
      form.address = c.address || ''
      form.active = c.active !== false
    } else {
      form.name = ''
      form.gender = 'M'
      form.contact = ''
      form.dob = '1990-01-01'
      form.barangay = 'Apokon'
      form.address = ''
      form.active = true
    }
  },
  { immediate: true }
)

function submitForm() {
  if (!form.name.trim()) return
  emit('submit', {
    ...form,
    address:
      form.address.trim() || `${form.barangay}, Tagum City, Davao del Norte`
  })
}
</script>
