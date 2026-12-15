<template>
  <div class="ev-verify-page">
    <header class="ev-verify-heading">
      <div>
        <div class="ev-verify-accent" />
        <h1>Verify Client ID</h1>
        <p>
          Type the client's ID or scan their QR code to check their event
          registration, then approve or complete it.
        </p>
      </div>
      <q-btn
        outline
        no-caps
        color="primary"
        icon="arrow_back"
        label="Back"
        @click="backToEvents"
      />
    </header>

    <section class="ev-verify-panel">
      <div class="ev-verify-card">
        <div class="ev-verify-icon">
          <q-icon name="badge" size="38px" />
        </div>
        <h2>Enter Client ID</h2>
        <p>Type the ID on the client's registration slip or pet card.</p>

        <div class="ev-verify-form">
          <q-input
            v-model="identifier"
            outlined
            autofocus
            label="Client or pet ID"
            placeholder="e.g. CL-2026-0002"
            @keyup.enter="verify"
          />
          <q-btn
            unelevated
            no-caps
            color="primary"
            label="Verify"
            :loading="loading"
            @click="verify"
          />
        </div>
        <div class="ev-verify-hint">Checks all events</div>

        <q-separator class="ev-verify-separator" />
        <p class="ev-verify-camera-copy">
          <strong>Using a phone?</strong> You can scan the QR code instead.
        </p>
        <div class="ev-verify-camera">
          <q-btn
            outline
            no-caps
            color="primary"
            icon="qr_code_scanner"
            :label="scanning ? 'Stop scan' : 'Scan QR code with camera'"
            :disable="loading"
            @click="scanning ? stopCamera() : startCamera()"
          />
          <span v-if="cameraMessage">{{ cameraMessage }}</span>
        </div>
        <video
          v-show="scanning"
          ref="videoRef"
          class="event-verify-video"
          playsinline
          muted
        />
        <q-banner
          v-if="error"
          dense
          rounded
          class="bg-red-1 text-negative q-mt-md"
        >
          {{ error }}
        </q-banner>
      </div>
    </section>

    <section v-if="hasSearched" class="ev-verify-results">
      <div v-if="!registrations.length" class="event-verify-empty">
        <q-icon name="search_off" size="32px" color="grey-5" />
        <div class="text-weight-bold">No registration found</div>
        <div class="text-caption text-grey-7">Check the ID and try again.</div>
      </div>
      <q-list v-else bordered separator class="rounded-borders">
        <q-item
          v-for="registration in registrations"
          :key="`${registration.event?.id}-${registration.id}`"
        >
          <q-item-section>
            <q-item-label class="row items-center q-gutter-sm">
              <span class="text-weight-bold">
                {{ registration.clientName }}
              </span>
              <StatusPill :status="registration.status" />
            </q-item-label>
            <q-item-label caption>
              {{
                (registration.animals || [])
                  .map(
                    animal => `${animal.name} (${animal.breed || animal.id})`
                  )
                  .join(', ')
              }}
            </q-item-label>
            <q-item-label caption>
              {{ registration.event?.name }} ·
              {{ formatDate(registration.event?.date) }} ·
              {{ registration.event?.location }}
            </q-item-label>
          </q-item-section>
          <q-item-section side>
            <q-btn
              outline
              dense
              no-caps
              color="primary"
              label="Open"
              @click="openRegistration(registration)"
            />
          </q-item-section>
        </q-item>
      </q-list>
    </section>
  </div>
</template>

<script setup>
import { onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'
import StatusPill from '@/components/shared/StatusPill.vue'
import { lookupEventRegistrations } from '@/services/events/eventsService'

const router = useRouter()
const identifier = ref('')
const registrations = ref([])
const loading = ref(false)
const hasSearched = ref(false)
const error = ref('')
const cameraMessage = ref('')
const videoRef = ref(null)
const scanning = ref(false)
let mediaStream = null
let scanFrame = 0

function normalizeIdentifier(value) {
  const raw = String(value || '').trim()
  if (!raw) return ''

  try {
    const parsed = JSON.parse(raw)
    if (parsed?.clientId) return String(parsed.clientId).trim().toUpperCase()
    if (parsed?.animalId) return String(parsed.animalId).trim().toUpperCase()
  } catch {
    return raw.toUpperCase()
  }

  return raw.toUpperCase()
}

async function verify() {
  const normalized = normalizeIdentifier(identifier.value)
  identifier.value = normalized
  error.value = ''
  if (!normalized) {
    error.value = 'Enter a client or animal ID first.'
    return
  }

  loading.value = true
  hasSearched.value = true
  try {
    registrations.value = await lookupEventRegistrations(normalized)
  } catch (requestError) {
    error.value =
      requestError?.response?.data?.message ||
      'Unable to look up that ID. Please try again.'
  } finally {
    loading.value = false
  }
}

async function startCamera() {
  error.value = ''
  if (!navigator.mediaDevices?.getUserMedia || !('BarcodeDetector' in window)) {
    cameraMessage.value =
      'QR scanning is not supported here. Type the ID instead.'
    return
  }

  try {
    const detector = new window.BarcodeDetector({ formats: ['qr_code'] })
    mediaStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: { ideal: 'environment' } }
    })
    if (!videoRef.value) {
      stopCamera()
      return
    }

    videoRef.value.srcObject = mediaStream
    await videoRef.value.play()
    scanning.value = true
    cameraMessage.value = 'Point the camera at the QR code.'
    const scan = async () => {
      if (!scanning.value || !videoRef.value) return
      if (videoRef.value.videoWidth) {
        let codes
        try {
          codes = await detector.detect(videoRef.value)
        } catch {
          stopCamera()
          cameraMessage.value =
            'The QR code could not be read. Type the ID instead.'
          return
        }
        if (codes[0]?.rawValue) {
          identifier.value = normalizeIdentifier(codes[0].rawValue)
          stopCamera()
          await verify()
          return
        }
      }
      scanFrame = requestAnimationFrame(scan)
    }
    scanFrame = requestAnimationFrame(scan)
  } catch {
    stopCamera()
    cameraMessage.value =
      'Camera is blocked or unavailable. Type the ID instead.'
  }
}

function stopCamera() {
  scanning.value = false
  cancelAnimationFrame(scanFrame)
  mediaStream?.getTracks().forEach(track => track.stop())
  mediaStream = null
  if (videoRef.value) videoRef.value.srcObject = null
}

function backToEvents() {
  router.push({ name: 'events' })
}

function openRegistration(registration) {
  stopCamera()
  router.push({
    name: 'events',
    query: {
      id: registration.event?.id,
      registration: registration.id
    }
  })
}

function formatDate(value) {
  if (!value) return '—'
  return new Date(`${value}T00:00:00`).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric'
  })
}

onBeforeUnmount(stopCamera)
</script>

<style scoped>
.ev-verify-page {
  min-height: 100%;
  padding: 22px 28px 40px;
  color: #0f4d2e;
  font-family: Inter, system-ui, sans-serif;
}

.ev-verify-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
}

.ev-verify-accent {
  width: 32px;
  height: 3px;
  margin-bottom: 10px;
  border-radius: 99px;
  background: #7c3aed;
}

.ev-verify-heading h1 {
  margin: 0;
  color: #11703f;
  font-size: 36px;
  font-weight: 800;
}

.ev-verify-heading p {
  margin: 6px 0 0;
  color: #4a6354;
}

.ev-verify-panel {
  display: grid;
  min-height: 480px;
  place-items: center;
  padding: 32px;
  border: 2px solid #dce9df;
  border-radius: 20px;
  background: #fff;
}

.ev-verify-card {
  width: min(560px, 100%);
  text-align: center;
}

.ev-verify-icon {
  display: grid;
  width: 80px;
  height: 80px;
  margin: 0 auto 18px;
  place-items: center;
  border-radius: 20px;
  background: #e1eee5;
  color: #11703f;
}

.ev-verify-card h2 {
  margin: 0;
  color: #0f4d2e;
  font-size: 28px;
  font-weight: 800;
}

.ev-verify-card > p {
  margin: 6px 0 32px;
  color: #4a6354;
}

.ev-verify-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 10px;
  align-items: end;
  text-align: left;
}

.ev-verify-form :deep(.q-field__control) {
  min-height: 46px;
  border-radius: 10px;
}

.ev-verify-form .q-btn {
  min-height: 46px;
  padding: 0 24px;
}

.ev-verify-hint,
.ev-verify-camera-copy {
  color: #4a6354;
  font-size: 13px;
  text-align: left;
}

.ev-verify-hint {
  margin-top: 6px;
}

.ev-verify-separator {
  margin: 24px 0 16px;
  border-top: 1px dashed #b9d1c1;
}

.ev-verify-camera-copy {
  margin: 0 0 8px;
}

.ev-verify-camera {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.ev-verify-camera span {
  color: #4a6354;
  font-size: 12px;
}

.ev-verify-results {
  max-width: 900px;
  margin: 20px auto 0;
}

.event-verify-video {
  display: block;
  width: min(100%, 440px);
  max-height: 300px;
  margin: 14px auto 0;
  border-radius: 14px;
  background: #101814;
  object-fit: cover;
}

.event-verify-empty {
  display: grid;
  justify-items: center;
  gap: 6px;
  padding: 28px 14px;
  border: 1px dashed var(--vrms-line);
  border-radius: 14px;
  text-align: center;
}

@media (max-width: 700px) {
  .ev-verify-page {
    padding: 18px 14px 28px;
  }

  .ev-verify-heading {
    flex-direction: column;
  }

  .ev-verify-panel {
    min-height: 420px;
    padding: 24px 18px;
  }

  .ev-verify-form {
    grid-template-columns: 1fr;
  }

  .ev-verify-form .q-btn {
    width: 100%;
  }
}
</style>
