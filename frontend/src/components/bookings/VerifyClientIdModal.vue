<template>
  <AppModal
    :model-value="modelValue"
    title="Verify Client ID / QR"
    subtitle="Enter a Tagum Vet Client ID (CL-2026-0001) or Animal ID (TCV-2026-0001)"
    max-width="520px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div class="q-gutter-md">
      <div class="row q-col-gutter-sm items-center">
        <div class="col">
          <q-input
            v-model="lookupId"
            outlined
            dense
            placeholder="CL-2026-0001 or TCV-2026-0001"
            @keydown.enter.prevent="runLookup"
          >
            <template #prepend><q-icon name="qr_code_2" /></template>
          </q-input>
        </div>
        <div class="col-auto">
          <q-btn
            color="primary"
            unelevated
            no-caps
            :loading="loading"
            label="Verify ID"
            @click="runLookup"
          />
        </div>
        <div class="col-auto">
          <q-btn
            outline
            no-caps
            color="primary"
            icon="photo_camera"
            label="Scan QR"
            @click="toggleCameraScan"
          />
        </div>
      </div>

      <q-banner v-if="cameraInfo" dense rounded class="bg-blue-1 text-blue-10">
        {{ cameraInfo }}
      </q-banner>

      <q-banner v-if="errorMsg" dense rounded class="bg-red-1 text-red-10">
        {{ errorMsg }}
      </q-banner>

      <q-card
        v-if="verifiedClient"
        flat
        bordered
        class="q-pa-md bg-surface-alt"
      >
        <div class="row items-center justify-between q-mb-sm">
          <div>
            <div class="text-subtitle1 text-weight-bold">
              {{ verifiedClient.name }}
            </div>
            <div class="text-caption vrms-muted">
              {{ verifiedClient.id }} · {{ verifiedClient.contact }}
            </div>
          </div>
          <StatusPill
            :status="verifiedClient.active ? 'Verified' : 'Inactive'"
          />
        </div>
        <div class="text-body2 q-mb-sm">
          <strong>Address:</strong> {{ verifiedClient.address }}
        </div>
        <div class="text-caption text-weight-bold q-mb-xs">
          Registered Pets ({{ verifiedClient.pets?.length || 0 }}) & Livestock
          ({{ verifiedClient.livestock?.length || 0 }})
        </div>
        <q-chip
          v-for="pet in verifiedClient.pets"
          :key="pet.id"
          dense
          color="green-1"
          text-color="primary"
          icon="pets"
        >
          {{ pet.name }} · {{ pet.species }} ({{ pet.id }})
        </q-chip>
      </q-card>
    </div>

    <template #actions>
      <q-btn
        flat
        no-caps
        color="grey-7"
        label="Close"
        @click="emit('update:modelValue', false)"
      />
      <q-btn
        v-if="verifiedClient"
        color="primary"
        unelevated
        no-caps
        label="Open Client Profile"
        :to="`/client-records?client=${verifiedClient.id}`"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { ref } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import StatusPill from '@/components/shared/StatusPill.vue'
import { lookupClientById } from '@/services/client-records/clientsService'

defineProps({
  modelValue: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue', 'verified'])

const lookupId = ref('CL-2026-0001')
const loading = ref(false)
const errorMsg = ref('')
const cameraInfo = ref('')
const verifiedClient = ref(null)

async function runLookup() {
  errorMsg.value = ''
  cameraInfo.value = ''
  verifiedClient.value = null
  if (!lookupId.value.trim()) {
    errorMsg.value = 'Enter a Client ID or Animal Tag ID to verify.'
    return
  }
  loading.value = true
  try {
    const client = await lookupClientById(lookupId.value.trim())
    verifiedClient.value = client
    emit('verified', client)
  } catch (err) {
    errorMsg.value =
      err?.response?.data?.message || 'Client ID could not be verified.'
  } finally {
    loading.value = false
  }
}

async function toggleCameraScan() {
  cameraInfo.value = ''
  if (
    typeof navigator === 'undefined' ||
    !navigator.mediaDevices?.getUserMedia
  ) {
    cameraInfo.value =
      'Camera hardware is unavailable in this environment. Enter CL-2026-0001 above to verify manually.'
    return
  }
  try {
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' }
    })
    stream.getTracks().forEach(t => t.stop())
    cameraInfo.value =
      'Camera permission granted. Point your QR reader or enter Client ID manually.'
  } catch {
    cameraInfo.value =
      'Camera access was declined or unavailable. Please type the Client ID above.'
  }
}
</script>
