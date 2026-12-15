<template>
  <q-dialog v-model="open">
    <q-card class="vrms-dialog-card">
      <div class="vrms-dialog-head">
        <div>
          <div class="text-subtitle1 text-weight-bold">Verify Client ID</div>
          <div class="text-caption" style="opacity: 0.85">Enter client code (e.g. CL-2026-0001) or client name</div>
        </div>
        <q-btn flat round dense icon="close" color="white" v-close-popup />
      </div>

      <q-card-section class="q-pa-lg">
        <div class="row q-gutter-sm q-mb-md">
          <q-input
            v-model="query"
            outlined
            dense
            class="col"
            placeholder="CL-2026-0001"
            @keyup.enter="lookup"
          />
          <q-btn unelevated color="primary" no-caps label="Verify" :loading="loading" @click="lookup" />
        </div>

        <div v-if="error" class="q-pa-md bg-red-1 text-negative rounded-borders text-body2">
          {{ error }}
        </div>

        <div v-else-if="result" class="q-pa-md bg-green-1 rounded-borders">
          <div class="row items-center justify-between q-mb-sm">
            <div>
              <div class="text-subtitle1 text-weight-bold text-primary">{{ result.client.name }}</div>
              <div class="text-caption text-grey-8">
                {{ result.client.client_code }} · {{ result.client.contact }} · Brgy. {{ result.client.barangay }}
              </div>
            </div>
            <span class="vrms-pill vrms-pill--success">Verified Client</span>
          </div>

          <div class="text-caption text-weight-bold text-grey-7 q-mt-sm q-mb-xs">Registered Animals</div>
          <div class="row q-gutter-xs">
            <q-chip
              v-for="animal in result.client.animals || []"
              :key="animal.id"
              dense
              color="white"
              text-color="primary"
            >
              {{ animal.name }} · {{ animal.species }} ({{ animal.breed || 'Native' }})
            </q-chip>
          </div>

          <div v-if="result.latest_booking" class="q-mt-md text-caption text-grey-9">
            Latest booking: <b>{{ result.latest_booking.booking_code }}</b> —
            {{ result.latest_booking.service }} on {{ result.latest_booking.booking_date }}
            ({{ result.latest_booking.status }})
          </div>
        </div>
      </q-card-section>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { computed, ref } from 'vue'
import { bookingsApi } from '@/services/vrmsService'

const props = defineProps({ modelValue: Boolean })
const emit = defineEmits(['update:modelValue'])

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const query = ref('')
const loading = ref(false)
const error = ref('')
const result = ref(null)

async function lookup() {
  if (!query.value.trim()) {
    error.value = 'Type a client ID or name first.'
    return
  }
  loading.value = true
  error.value = ''
  result.value = null
  try {
    result.value = await bookingsApi.verifyClient(query.value.trim())
  } catch (err) {
    error.value = err.response?.data?.message || 'No client found for that ID.'
  } finally {
    loading.value = false
  }
}
</script>
