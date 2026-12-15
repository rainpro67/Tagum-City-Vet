<template>
  <section class="verify-page">
    <header class="verify-header">
      <div>
        <div class="verify-accent" />
        <h1>Verify Client ID</h1>
        <p
          >Type the client's ID to check their booking, then approve or complete
          it.</p
        >
      </div>
      <q-btn
        outline
        no-caps
        color="primary"
        label="Back"
        icon="arrow_back"
        @click="emit('back')"
      />
    </header>

    <div class="verify-card">
      <div class="verify-icon"><q-icon name="badge" size="38px" /></div>
      <h2>{{ verifiedClient ? 'Client verified' : 'Enter Client ID' }}</h2>
      <p>Type the ID on the client's registration slip or pet card.</p>

      <q-form class="verify-form" @submit.prevent="runLookup()">
        <label for="client-id">Client or pet ID</label>
        <div class="verify-input-row">
          <q-input
            id="client-id"
            v-model="lookupId"
            outlined
            dense
            placeholder="CL-2026-0002"
            autocomplete="off"
            :disable="loading"
          />
          <q-btn
            type="submit"
            unelevated
            no-caps
            color="primary"
            :loading="loading"
            label="Verify"
          />
        </div>
        <span class="verify-help">Checks all upcoming bookings</span>
      </q-form>

      <div class="verify-divider" />
      <p class="scan-copy"
        ><q-icon name="qr_code_2" /> <strong>Using a phone?</strong> You can
        scan the QR code instead.</p
      >
      <q-btn
        outline
        no-caps
        color="primary"
        icon="photo_camera"
        :label="cameraActive ? 'Stop scanning' : 'Scan QR code with camera'"
        @click="toggleCameraScan"
      />

      <video
        v-if="cameraActive"
        ref="cameraVideo"
        class="verify-camera"
        playsinline
        muted
      />
      <q-banner
        v-if="errorMsg"
        dense
        rounded
        class="bg-red-1 text-red-10 q-mt-md"
      >
        {{ errorMsg }}
      </q-banner>
      <q-banner
        v-if="cameraInfo"
        dense
        rounded
        class="bg-blue-1 text-blue-10 q-mt-md"
      >
        {{ cameraInfo }}
      </q-banner>

      <div v-if="verifiedClient" class="verified-client">
        <div class="verified-title">
          <div>
            <strong>{{ verifiedClient.name }}</strong>
            <span
              >{{ verifiedClient.id }} ·
              {{ verifiedClient.contact || 'No contact number' }}</span
            >
          </div>
          <q-badge
            color="positive"
            :label="verifiedClient.active ? 'Verified' : 'Inactive'"
          />
        </div>
        <p><strong>Address:</strong> {{ verifiedClient.address || '—' }}</p>
        <p>
          Registered animals:
          {{ verifiedClient.pets?.length || 0 }} pets ·
          {{ verifiedClient.livestock?.length || 0 }} livestock groups
        </p>
        <div class="animal-chips">
          <q-chip
            v-for="animal in registeredAnimals"
            :key="animal.id"
            dense
            color="green-1"
            text-color="primary"
            icon="pets"
          >
            {{ animal.name || animal.species }} · {{ animal.id }}
          </q-chip>
        </div>
        <q-btn
          outline
          no-caps
          color="primary"
          class="q-mt-md"
          label="Open Client Profile"
          :to="`/client-records?client=${verifiedClient.id}`"
        />
      </div>
      <div v-if="verifiedClient" class="booking-results">
        <h3>Bookings found</h3>
        <p v-if="!matchedBookings.length" class="booking-empty">
          No booking is linked to this client or animal ID.
        </p>
        <article
          v-for="booking in matchedBookings"
          :key="booking.id"
          class="booking-result"
        >
          <div class="booking-result-main">
            <div>
              <strong>{{ booking.clientName }}</strong>
              <span
                >{{ booking.service }} · {{ booking.date }} ·
                {{ bookingTime(booking.hour) }}</span
              >
              <small>{{
                booking.animals
                  .map(animal => animal.name || animal.species)
                  .join(', ')
              }}</small>
            </div>
            <q-badge
              :color="
                booking.status === 'Pending'
                  ? 'warning'
                  : booking.status === 'Approved'
                    ? 'positive'
                    : 'grey-6'
              "
              :label="booking.status"
            />
          </div>
          <div class="booking-result-actions">
            <q-btn
              outline
              no-caps
              color="primary"
              label="View"
              @click="emit('open-booking', booking)"
            />
            <q-btn
              v-if="booking.status === 'Pending' && canRespond"
              unelevated
              no-caps
              color="positive"
              label="Approve"
              @click="emit('approve-booking', booking)"
            />
            <q-btn
              v-if="canCompleteBooking(booking)"
              unelevated
              no-caps
              color="positive"
              label="Mark completed"
              @click="emit('complete-booking', booking)"
            />
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, nextTick, onUnmounted, ref } from 'vue'
import { fetchBookings } from '@/services/bookings/bookingsService'
import { lookupClientById } from '@/services/client-records/clientsService'

const props = defineProps({
  canRespond: { type: Boolean, default: false },
  canComplete: { type: Boolean, default: false }
})

const emit = defineEmits([
  'back',
  'open-booking',
  'approve-booking',
  'complete-booking'
])

const lookupId = ref('')
const loading = ref(false)
const errorMsg = ref('')
const cameraInfo = ref('')
const verifiedClient = ref(null)
const bookings = ref([])
const cameraActive = ref(false)
const cameraVideo = ref(null)
const registeredAnimals = computed(() => [
  ...(verifiedClient.value?.pets || []),
  ...(verifiedClient.value?.livestock || [])
])
const matchedBookings = computed(() =>
  bookings.value
    .filter(
      booking =>
        booking.clientId === verifiedClient.value?.id ||
        (booking.animals || []).some(animal =>
          registeredAnimals.value.some(
            registered => registered.id === animal.id
          )
        )
    )
    .sort((a, b) => {
      const priority = {
        Pending: 0,
        Approved: 1,
        Completed: 2,
        Rejected: 3,
        Cancelled: 4
      }
      return (
        (priority[a.status] ?? 5) - (priority[b.status] ?? 5) ||
        a.date.localeCompare(b.date) ||
        Number(a.hour) - Number(b.hour)
      )
    })
)

async function runLookup(rawId = lookupId.value) {
  errorMsg.value = ''
  cameraInfo.value = ''
  verifiedClient.value = null
  bookings.value = []
  const id = decodeLookupId(rawId).toUpperCase()
  lookupId.value = id
  if (!id) {
    errorMsg.value = 'Enter a Client ID or Animal Tag ID to verify.'
    return
  }

  loading.value = true
  try {
    const [client, bookingList] = await Promise.all([
      lookupClientById(id),
      fetchBookings()
    ])
    verifiedClient.value = client
    bookings.value = bookingList
  } catch (error) {
    errorMsg.value =
      error?.response?.data?.message || 'Client ID could not be verified.'
  } finally {
    loading.value = false
  }
}

async function toggleCameraScan() {
  if (cameraActive.value) {
    stopCameraScan()
    return
  }

  cameraInfo.value = ''
  if (
    typeof navigator === 'undefined' ||
    !navigator.mediaDevices?.getUserMedia ||
    typeof window === 'undefined' ||
    typeof window.BarcodeDetector !== 'function'
  ) {
    cameraInfo.value =
      'QR scanning is not supported in this browser. Enter the ID above to verify manually.'
    return
  }

  try {
    cameraStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' }
    })
    cameraActive.value = true
    await nextTick()
    cameraVideo.value.srcObject = cameraStream
    await cameraVideo.value.play()
    barcodeDetector = new window.BarcodeDetector({ formats: ['qr_code'] })
    scanFrame()
  } catch {
    stopCameraScan()
    cameraInfo.value =
      'Camera access was declined or unavailable. Please type the ID above.'
  }
}

let cameraStream = null
let barcodeDetector = null
let scanFrameId = null

async function scanFrame() {
  if (!cameraActive.value || !cameraVideo.value || !barcodeDetector) return

  try {
    const results = await barcodeDetector.detect(cameraVideo.value)
    if (results.length) {
      const code = results[0].rawValue
      stopCameraScan()
      await runLookup(code)
      return
    }
  } catch {
    stopCameraScan()
    cameraInfo.value =
      'Unable to read this QR code. Please enter the ID manually.'
    return
  }

  scanFrameId = requestAnimationFrame(scanFrame)
}

function stopCameraScan() {
  cameraActive.value = false
  if (scanFrameId !== null) cancelAnimationFrame(scanFrameId)
  scanFrameId = null
  cameraStream?.getTracks().forEach(track => track.stop())
  cameraStream = null
  barcodeDetector = null
}

function decodeLookupId(value) {
  const raw = String(value || '').trim()
  if (!raw) return ''

  try {
    const parsed = JSON.parse(raw)
    return parsed.animalId || parsed.clientId || raw
  } catch {
    return raw
  }
}

function bookingTime(hour) {
  const start = Number(hour)
  const end = (start + 1) % 24
  const format = value => `${value % 12 || 12}:00 ${value < 12 ? 'AM' : 'PM'}`
  return `${format(start)}–${format(end)}`
}

function canCompleteBooking(booking) {
  const statuses = (booking.animals || []).map(animal =>
    String(animal.status || 'pending')
      .trim()
      .toLowerCase()
  )
  return (
    props.canComplete &&
    booking.status === 'Approved' &&
    statuses.length > 0 &&
    statuses.every(status =>
      ['approved', 'rejected', 'completed'].includes(status)
    ) &&
    statuses.includes('approved')
  )
}

onUnmounted(stopCameraScan)
</script>

<style scoped lang="scss">
$green: #11703f;
$green-dark: #0f4d2e;
$muted: #4a6354;
$line: #c9ded0;

.verify-page {
  min-height: calc(100vh - 100px);
  color: $green-dark;
}

.verify-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 24px;
}

.verify-accent {
  width: 28px;
  height: 3px;
  margin-bottom: 12px;
  border-radius: 4px;
  background: #7c3aed;
}

.verify-header h1 {
  margin: 0;
  color: $green;
  font-size: clamp(30px, 3.2vw, 40px);
  font-weight: 800;
}

.verify-header p {
  margin: 4px 0 0;
  color: $muted;
}

.verify-card {
  display: flex;
  min-height: 470px;
  flex-direction: column;
  align-items: center;
  padding: 44px 24px;
  border: 2px solid #e0ece3;
  border-radius: 22px;
  background: #fff;
  text-align: center;
}

.verify-icon {
  display: grid;
  width: 80px;
  height: 80px;
  place-items: center;
  border-radius: 20px;
  background: #e0ece3;
  color: $green;
}

.verify-card h2 {
  margin: 16px 0 2px;
  color: $green-dark;
  font-size: 27px;
  font-weight: 800;
}

.verify-card > p {
  margin: 0;
  color: $muted;
}

.verify-form {
  width: min(560px, 100%);
  margin-top: 36px;
  text-align: left;
}

.verify-form label {
  display: block;
  margin-bottom: 8px;
  color: $muted;
  font-size: 12px;
  font-weight: 800;
  text-transform: uppercase;
}

.verify-input-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 10px;
}

.verify-input-row :deep(.q-field__control) {
  height: 46px;
  border-radius: 12px;
}

.verify-input-row :deep(.q-btn) {
  min-width: 96px;
  border-radius: 12px;
  font-weight: 700;
}

.verify-help {
  display: block;
  margin-top: 8px;
  color: $muted;
  font-size: 12px;
}

.verify-divider {
  width: min(560px, 100%);
  margin: 28px 0 16px;
  border-top: 2px dashed $line;
}

.scan-copy {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 12px !important;
}

.verified-client {
  width: min(560px, 100%);
  margin-top: 24px;
  padding: 18px;
  border-radius: 16px;
  background: #eaf3ec;
  text-align: left;
}

.verified-title {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}

.verified-title div {
  display: flex;
  flex-direction: column;
}

.verified-title strong {
  color: $green-dark;
  font-size: 18px;
}

.verified-title span,
.verified-client p {
  color: $muted;
  font-size: 13px;
}

.verified-client p {
  margin: 12px 0 0;
}

.booking-results {
  width: min(560px, 100%);
  margin-top: 20px;
  text-align: left;
}

.booking-results h3 {
  margin: 0 0 10px;
  color: $green-dark;
  font-size: 18px;
  font-weight: 800;
}

.booking-result {
  margin-top: 10px;
  padding: 14px;
  border: 1px solid $line;
  border-radius: 14px;
  background: #fff;
}

.booking-result-main,
.booking-result-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.booking-result-main > div {
  display: flex;
  flex-direction: column;
}

.booking-result-main span,
.booking-result-main small,
.booking-empty {
  color: $muted;
  font-size: 12px;
}

.booking-result-actions {
  justify-content: flex-end;
  margin-top: 12px;
  flex-wrap: wrap;
}

.verify-camera {
  width: min(420px, 100%);
  margin-top: 16px;
  border-radius: 14px;
  background: #111;
}

.animal-chips {
  display: flex;
  flex-wrap: wrap;
}

@media (max-width: 600px) {
  .verify-header {
    align-items: flex-start;
  }

  .verify-card {
    padding: 32px 16px;
  }

  .verify-input-row {
    grid-template-columns: 1fr;
  }
}
</style>
