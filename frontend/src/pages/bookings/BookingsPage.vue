<template>
  <div class="bk-page">
    <VerifyClientIdPage
      v-if="verifyOpen"
      :can-respond="authStore.can('bookings.respond')"
      :can-complete="authStore.can('bookings.complete')"
      @back="verifyOpen = false"
      @open-booking="openVerifiedBooking"
      @approve-booking="approveVerifiedBooking"
      @complete-booking="completeVerifiedBooking"
    />

    <div v-else>
      <div v-if="!selectedBooking">
        <!-- Page header -->
        <div class="bk-head">
          <div>
            <div class="bk-accent" />
            <h1 class="bk-title">Bookings</h1>
            <p class="bk-sub">
              See who booked a visit, when they are coming, and what for. Click
              a name to review the booking.
            </p>
          </div>

          <div class="bk-head-actions no-print">
            <q-btn
              v-if="authStore.can('bookings.verify')"
              outline
              no-caps
              unelevated
              class="bk-btn bk-btn--outline"
              icon="badge"
              label="Check Client ID"
              @click="verifyOpen = true"
            />
            <q-btn
              v-if="authStore.can('bookings.create')"
              unelevated
              no-caps
              class="bk-btn bk-btn--solid"
              icon="add"
              label="New Booking"
              @click="newBookingOpen = true"
            />
          </div>
        </div>

        <!-- Section title -->
        <div class="bk-section">
          <h2 class="bk-h2">Client Bookings</h2>
          <span v-if="pendingCount" class="bk-pending-badge">
            {{ pendingBadgeText }}
          </span>
        </div>
        <p class="bk-hours">
          Office hours 8:00 AM – 5:00 PM · 1 hour per booking · Time slots stay
          locked until you turn them on in Manage Schedule
        </p>

        <!-- Toolbar -->
        <div class="bk-toolbar no-print">
          <label class="bk-search">
            <q-icon name="search" size="20px" />
            <input
              v-model="search"
              type="text"
              placeholder="Search name, service, place, status, date…"
            />
          </label>

          <q-btn
            flat
            no-caps
            class="bk-filter-btn"
            icon="filter_list"
            aria-label="Filters"
          >
            <q-badge v-if="activeFilters" floating rounded color="primary">
              {{ activeFilters }}
            </q-badge>
            <q-menu anchor="bottom left" self="top left" :offset="[0, 8]">
              <div class="bk-menu">
                <div class="bk-menu-title">Show only…</div>
                <q-select
                  use-input
                  v-model="statusFilter"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Status"
                  :options="statusOptions"
                />
                <q-select
                  use-input
                  v-model="whereFilter"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Where"
                  :options="whereOptions"
                />
                <q-select
                  use-input
                  v-model="serviceFilter"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Service"
                  :options="serviceOptions"
                />
                <q-select
                  use-input
                  v-model="timeOfDayFilter"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Time of day"
                  :options="timeOfDayOptions"
                />
                <q-btn
                  flat
                  dense
                  no-caps
                  color="primary"
                  label="Clear filters"
                  @click="clearFilters"
                />
              </div>
            </q-menu>
          </q-btn>

          <div class="bk-spacer" />

          <div class="bk-dates">
            <input v-model="dateFrom" type="date" class="bk-date" />
            <span class="bk-to">to</span>
            <input v-model="dateTo" type="date" class="bk-date" />
          </div>

          <q-btn
            v-if="authStore.can('bookings.schedule')"
            unelevated
            no-caps
            class="bk-btn bk-btn--solid"
            label="Manage Schedule"
            @click="scheduleOpen = true"
          />
        </div>

        <SkeletonCards v-if="loading" :count="3" height="90px" />
        <ErrorState v-else-if="error" :message="error" @retry="loadData" />

        <!-- Table -->
        <div v-else class="bk-table-wrap">
          <table class="bk-table">
            <thead>
              <tr>
                <th>Client name</th>
                <th>Where (visit)</th>
                <th>No. of animals</th>
                <th>Service</th>
                <th>Date &amp; time (1 hr)</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="b in sortedBookings"
                :key="b.id"
                :class="['bk-row', rowClass(b.status)]"
                tabindex="0"
                @click="selectedBooking = b"
                @keydown.enter="selectedBooking = b"
              >
                <td class="bk-name">{{ b.clientName }}</td>
                <td>{{ visitLabel(b) }}</td>
                <td class="bk-num">{{ b.animals?.length || 0 }}</td>
                <td>{{ b.service }}</td>
                <td class="bk-when">
                  <strong>{{ whenDate(b.date) }}</strong>
                  <span>{{ formatHourRange(b.hour) }}</span>
                </td>
                <td>
                  <span :class="['bk-pill', pillClass(b.status)]">
                    {{ b.status }}
                  </span>
                  <div v-if="b.reason && isClosed(b.status)" class="bk-reason">
                    {{ b.reason }}
                  </div>
                </td>
              </tr>
              <tr v-if="!sortedBookings.length">
                <td colspan="6" class="bk-empty">
                  No bookings match your search or filters.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <BookingDetailView
        v-else
        :booking="selectedBooking"
        :can-respond="authStore.can('bookings.respond')"
        :can-complete="authStore.can('bookings.complete')"
        :saving="saving"
        @back="selectedBooking = null"
        @approve="requestApproval"
        @reject="openReasonPrompt('Rejected')"
        @complete="changeStatus(selectedBooking, 'Completed')"
        @cancel="openReasonPrompt('Cancelled')"
        @animal-action="handleAnimalAction"
      />

      <!-- Reason Modal for Reject / Cancel -->
      <AppModal
        v-model="reasonModalOpen"
        :title="
          reasonTargetStatus === 'Rejected'
            ? 'Reject Booking'
            : 'Cancel Booking'
        "
        width="460px"
      >
        <div class="q-gutter-sm">
          <div class="text-caption vrms-muted">Quick reasons:</div>
          <div class="row q-gutter-xs">
            <q-chip
              v-for="chip in quickReasons"
              :key="chip"
              clickable
              outline
              color="primary"
              @click="reasonText = chip"
            >
              {{ chip }}
            </q-chip>
          </div>
          <q-input
            v-model="reasonText"
            outlined
            dense
            type="textarea"
            rows="2"
            label="Reason (required)"
          />
        </div>
        <template #footer>
          <q-btn
            flat
            no-caps
            color="grey-7"
            label="Back"
            @click="reasonModalOpen = false"
          />
          <q-btn
            color="negative"
            unelevated
            no-caps
            :disable="!reasonText.trim()"
            label="Confirm"
            @click="confirmReasonStatus"
          />
        </template>
      </AppModal>

      <AppModal
        v-model="lotNumberModalOpen"
        :title="lotNumberModalTitle"
        :subtitle="
          selectedBooking
            ? `${selectedBooking.clientName} · ${selectedBooking.service}`
            : ''
        "
        width="460px"
        persistent
      >
        <div class="q-gutter-sm">
          <div
            v-if="conditionalMedicineApproval"
            class="text-body2 text-weight-medium"
          >
            Will medicine be used for this service?
          </div>
          <q-option-group
            v-if="conditionalMedicineApproval"
            v-model="medicineUsedChoice"
            :options="[
              { label: 'Yes', value: true },
              { label: 'No', value: false }
            ]"
            type="radio"
            inline
            color="primary"
          />
          <q-input
            v-if="showLotNumberInput"
            v-model="lotNumberText"
            outlined
            autofocus
            maxlength="100"
            label="Medicine lot number"
            :placeholder="lotNumberInputPlaceholder"
            @keyup.enter="confirmApproval"
          />
          <div
            v-if="conditionalMedicineApproval && medicineUsedChoice === false"
            class="text-caption text-grey-7"
          >
            No lot number is needed when medicine will not be used.
          </div>
        </div>
        <template #footer>
          <q-btn
            flat
            no-caps
            color="grey-7"
            label="Cancel"
            :disable="saving"
            @click="closeLotNumberModal"
          />
          <q-btn
            color="positive"
            unelevated
            no-caps
            label="Confirm"
            :loading="saving"
            :disable="!canConfirmLotNumber"
            @click="confirmApproval"
          />
        </template>
      </AppModal>

      <AppModal
        v-model="approvalSuccessOpen"
        title="Booking approved"
        width="420px"
      >
        <div class="column items-center q-gutter-sm text-center q-py-md">
          <q-icon name="check_circle" color="positive" size="56px" />
          <div class="text-h5 text-weight-bold text-positive">Approved</div>
          <div class="vrms-muted">{{ approvalSuccessMessage }}</div>
        </div>
        <template #footer>
          <q-btn
            unelevated
            no-caps
            color="positive"
            class="full-width"
            label="OK"
            @click="approvalSuccessOpen = false"
          />
        </template>
      </AppModal>

      <ManageScheduleModal
        v-model="scheduleOpen"
        :schedule-map="scheduleMap"
        :bookings="bookings"
        :saving="saving"
        @save="handleSaveSchedule"
      />

      <NewBookingModal
        v-model="newBookingOpen"
        :saving="saving"
        :bookings="bookings"
        :schedule-map="scheduleMap"
        @submit="handleCreateBooking"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppModal from '@/components/shared/AppModal.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import BookingDetailView from '@/components/bookings/BookingDetailView.vue'
import ManageScheduleModal from '@/components/bookings/ManageScheduleModal.vue'
import NewBookingModal from '@/components/bookings/NewBookingModal.vue'
import VerifyClientIdPage from '@/components/bookings/VerifyClientIdPage.vue'
import { logAction } from '@/services/audit-log/logger'
import {
  createBooking,
  fetchBookings,
  fetchSchedule,
  saveSchedule,
  updateBooking
} from '@/services/bookings/bookingsService'
import { useAuthStore } from '@/stores/authStore'
import { formatDate, formatHourRange } from '@/utils/formatters'
import { useToast } from '@/utils/toast'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const bookings = ref([])
const scheduleMap = ref({})

const search = ref(String(route.query.q || ''))
const statusFilter = ref(String(route.query.status || ''))
const whereFilter = ref(String(route.query.where || ''))
const serviceFilter = ref(String(route.query.service || ''))
const timeOfDayFilter = ref(String(route.query.time || ''))
const dateFrom = ref(String(route.query.from || ''))
const dateTo = ref(String(route.query.to || ''))

const selectedBooking = ref(null)
const scheduleOpen = ref(false)
const newBookingOpen = ref(false)
const verifyOpen = ref(false)
const saving = ref(false)

const reasonModalOpen = ref(false)
const reasonTargetStatus = ref('Rejected')
const reasonText = ref('')
const lotNumberModalOpen = ref(false)
const lotNumberText = ref('')
const medicineUsedChoice = ref(null)
const approvalSuccessOpen = ref(false)
const approvalSuccessMessage = ref('')
const pendingAnimalApproval = ref(null)
const conditionalMedicineApproval = computed(() =>
  isOptionalMedicineService(selectedBooking.value?.service)
)
const showLotNumberInput = computed(
  () => !conditionalMedicineApproval.value || medicineUsedChoice.value === true
)
const canConfirmLotNumber = computed(() => {
  if (conditionalMedicineApproval.value) {
    if (medicineUsedChoice.value === null) return false
    if (medicineUsedChoice.value === false) return true
  }
  return Boolean(lotNumberText.value.trim())
})
const lotNumberModalTitle = computed(() =>
  conditionalMedicineApproval.value
    ? 'Medicine use for approval'
    : 'Enter medicine lot number'
)
const lotNumberInputPlaceholder = computed(() =>
  selectedBooking.value?.service?.toLowerCase() === 'vaccination'
    ? 'e.g. ARV-2601'
    : 'Enter the medicine lot number'
)
const quickReasons = [
  'Full slot capacity',
  'Outside service barangay',
  'Incomplete animal info',
  'Schedule conflict',
  'Client requested cancellation'
]

const statusOptions = [
  { label: 'All', value: '' },
  { label: 'Pending', value: 'Pending' },
  { label: 'Approved', value: 'Approved' },
  { label: 'Completed', value: 'Completed' },
  { label: 'Rejected', value: 'Rejected' },
  { label: 'Cancelled', value: 'Cancelled' }
]
const whereOptions = [
  { label: 'All', value: '' },
  { label: 'Clinic', value: 'Clinic' },
  { label: 'Home visit', value: 'Home visit' }
]
const serviceOptions = computed(() => [
  { label: 'All', value: '' },
  ...[
    ...new Set([
      'Vaccination',
      'Check-up',
      'Deworming',
      'Castration',
      'Livestock Health',
      ...bookings.value.map(booking => booking.service).filter(Boolean)
    ])
  ]
    .sort()
    .map(service => ({ label: service, value: service }))
])
const timeOfDayOptions = [
  { label: 'All day', value: '' },
  { label: 'Morning', value: 'morning' },
  { label: 'Afternoon', value: 'afternoon' }
]

const pendingCount = computed(
  () => bookings.value.filter(b => b.status === 'Pending').length
)
const visiblePendingCount = computed(
  () => filteredBookings.value.filter(b => b.status === 'Pending').length
)
const pendingBadgeText = computed(() => {
  const hidden = pendingCount.value - visiblePendingCount.value
  return `${visiblePendingCount.value} pending approval${
    hidden > 0 ? ` · ${hidden} hidden by filters or dates` : ''
  }`
})
const activeFilters = computed(
  () =>
    [statusFilter, whereFilter, serviceFilter, timeOfDayFilter].filter(
      filter => filter.value
    ).length
)

const filteredBookings = computed(() => {
  const q = search.value.trim().toLowerCase()
  return bookings.value.filter(b => {
    if (statusFilter.value && b.status !== statusFilter.value) return false
    if (whereFilter.value && b.where !== whereFilter.value) return false
    if (serviceFilter.value && b.service !== serviceFilter.value) return false
    if (timeOfDayFilter.value === 'morning' && Number(b.hour) >= 12)
      return false
    if (timeOfDayFilter.value === 'afternoon' && Number(b.hour) < 12)
      return false
    if (dateFrom.value && b.date < dateFrom.value) return false
    if (dateTo.value && b.date > dateTo.value) return false
    if (q) {
      const hay = [
        b.id,
        b.clientName,
        b.where,
        b.location,
        b.service,
        b.status,
        b.reason,
        b.contact,
        b.address,
        b.date,
        whenDate(b.date),
        formatHourRange(b.hour),
        ...(b.animals || []).map(a =>
          [a.name, a.species, a.breed, a.id].filter(Boolean).join(' ')
        )
      ]
        .join(' ')
        .toLowerCase()
      if (!hay.includes(q)) return false
    }
    return true
  })
})

// Pending first (they need action), then by date and hour.
const sortedBookings = computed(() =>
  [...filteredBookings.value].sort((a, b) => {
    const pa = a.status === 'Pending' ? 0 : 1
    const pb = b.status === 'Pending' ? 0 : 1
    if (pa !== pb) return pa - pb
    if (a.date !== b.date) return a.date < b.date ? -1 : 1
    return (a.hour || 0) - (b.hour || 0)
  })
)

function pillClass(status) {
  return (
    {
      Pending: 'is-pending',
      Approved: 'is-approved',
      Completed: 'is-completed',
      Rejected: 'is-closed',
      Cancelled: 'is-closed'
    }[status] || 'is-closed'
  )
}
function rowClass(status) {
  return status === 'Pending' ? 'is-pending-row' : ''
}
function isClosed(status) {
  return status === 'Rejected' || status === 'Cancelled'
}
function serviceMedicineLotRequirement(service) {
  const normalized = service?.trim().toLowerCase()
  if (['vaccination', 'deworming', 'castration'].includes(normalized)) {
    return 'required'
  }
  if (isOptionalMedicineService(normalized)) return 'conditional'
  return 'none'
}
function isOptionalMedicineService(service) {
  return ['check-up', 'livestock health'].includes(
    service?.trim().toLowerCase()
  )
}
// Display only: "Tue, Nov 24, 2026" like the prototype.
function whenDate(date) {
  return new Date(`${date}T00:00:00`).toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    year: 'numeric'
  })
}
function visitLabel(booking) {
  return booking.where === 'Clinic'
    ? 'Clinic · Main Branch'
    : `Home visit · ${booking.location}`
}
function clearFilters() {
  statusFilter.value = ''
  whereFilter.value = ''
  serviceFilter.value = ''
  timeOfDayFilter.value = ''
}

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    const [list, sched] = await Promise.all([fetchBookings(), fetchSchedule()])
    bookings.value = list
    scheduleMap.value = sched
    if (selectedBooking.value) {
      selectedBooking.value =
        bookings.value.find(b => b.id === selectedBooking.value.id) || null
    }
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load bookings.'
  } finally {
    loading.value = false
  }
}

async function changeStatus(
  booking,
  status,
  reason = '',
  lotNo = '',
  medicineUsed
) {
  saving.value = true
  try {
    const payload = {
      status,
      reason,
      cancelledBy: status === 'Cancelled' ? authStore.user?.name : ''
    }
    if (lotNo) payload.lotNo = lotNo
    if (typeof medicineUsed === 'boolean') payload.medicineUsed = medicineUsed
    const updated = await updateBooking(booking.id, payload)
    await logAction(
      'Bookings',
      `${status} booking`,
      `${booking.id} · ${booking.clientName}`,
      lotNo
        ? `${booking.service} on ${booking.date} · Lot ${lotNo}`
        : reason || `${booking.service} on ${booking.date}`
    )
    if (!(
      status === 'Approved' &&
      (lotNo || typeof medicineUsed === 'boolean')
    )) {
      toast.success(`Booking ${booking.id} marked ${status}.`)
    }
    await loadData()
    selectedBooking.value = updated
    return updated
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update booking.')
    return null
  } finally {
    saving.value = false
  }
}

async function handleAnimalAction({
  animalId,
  status,
  reason = '',
  lotNo = ''
}) {
  const booking = selectedBooking.value
  if (!booking) return

  if (
    status === 'Approved' &&
    serviceMedicineLotRequirement(booking.service) === 'required' &&
    !booking.lotNo &&
    !lotNo
  ) {
    pendingAnimalApproval.value = { animalId, status, reason }
    lotNumberText.value = ''
    medicineUsedChoice.value = true
    lotNumberModalOpen.value = true
    return null
  }

  const targetAnimal = (booking.animals || []).find(
    animal => animal.id === animalId
  )
  if (!targetAnimal) {
    toast.error('This animal is no longer attached to the booking.')
    return
  }

  const animals = booking.animals.map(animal =>
    animal.id === animalId ? { ...animal, status, reason } : animal
  )

  saving.value = true
  try {
    const payload = { animals }
    if (lotNo) payload.lotNo = lotNo
    const updated = await updateBooking(booking.id, payload)
    await logAction(
      'Bookings',
      `${status} animal registration`,
      `${targetAnimal.id} · ${targetAnimal.name || targetAnimal.species}`,
      reason || `${booking.service} · ${booking.clientName}`
    )
    await loadData()
    selectedBooking.value = updated
    toast.success(
      `${targetAnimal.name || targetAnimal.species} marked ${status}.`
    )
    return updated
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update animal.')
    return null
  } finally {
    saving.value = false
  }
}

function requestApproval() {
  if (!selectedBooking.value) return
  const lotRequirement = serviceMedicineLotRequirement(
    selectedBooking.value.service
  )
  if (lotRequirement !== 'none') {
    lotNumberText.value = selectedBooking.value.lotNo || ''
    medicineUsedChoice.value =
      lotRequirement === 'required'
        ? true
        : selectedBooking.value.lotNo
          ? true
          : null
    lotNumberModalOpen.value = true
    return
  }
  changeStatus(selectedBooking.value, 'Approved')
}

function closeLotNumberModal() {
  if (saving.value) return
  lotNumberModalOpen.value = false
  lotNumberText.value = ''
  medicineUsedChoice.value = null
  pendingAnimalApproval.value = null
}

async function confirmApproval() {
  const booking = selectedBooking.value
  const lotNo = lotNumberText.value.trim()
  if (!booking || saving.value) return
  if (pendingAnimalApproval.value) {
    if (!lotNo) return
    const result = await handleAnimalAction({
      ...pendingAnimalApproval.value,
      lotNo
    })
    if (result) {
      lotNumberModalOpen.value = false
      lotNumberText.value = ''
      medicineUsedChoice.value = null
      pendingAnimalApproval.value = null
    }
    return
  }
  const medicineUsed = conditionalMedicineApproval.value
    ? medicineUsedChoice.value
    : undefined
  if (
    (conditionalMedicineApproval.value && medicineUsed === null) ||
    (showLotNumberInput.value && !lotNo)
  ) {
    return
  }
  const approved = await changeStatus(
    booking,
    'Approved',
    '',
    medicineUsed === false ? '' : lotNo,
    medicineUsed
  )
  if (approved) {
    lotNumberModalOpen.value = false
    lotNumberText.value = ''
    medicineUsedChoice.value = null
    approvalSuccessMessage.value = `${approved.clientName}'s booking is now approved.`
    approvalSuccessOpen.value = true
  }
}

function openVerifiedBooking(booking) {
  verifyOpen.value = false
  selectedBooking.value =
    bookings.value.find(item => item.id === booking.id) || booking
}

async function approveVerifiedBooking(booking) {
  openVerifiedBooking(booking)
  await nextTick()
  requestApproval()
}

async function completeVerifiedBooking(booking) {
  openVerifiedBooking(booking)
  await nextTick()
  await changeStatus(selectedBooking.value, 'Completed')
}

function openReasonPrompt(status) {
  reasonTargetStatus.value = status
  reasonText.value = ''
  reasonModalOpen.value = true
}

async function confirmReasonStatus() {
  if (!selectedBooking.value || !reasonText.value.trim()) return
  reasonModalOpen.value = false
  await changeStatus(
    selectedBooking.value,
    reasonTargetStatus.value,
    reasonText.value.trim()
  )
}

async function handleSaveSchedule({ date, hours }) {
  saving.value = true
  try {
    scheduleMap.value = await saveSchedule(date, hours)
    await logAction(
      'Bookings',
      'Updated booking schedule',
      date,
      `${hours.length} open hour slots`
    )
    scheduleOpen.value = false
    toast.success(`Updated office schedule for ${formatDate(date)}.`)
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not save schedule.')
  } finally {
    saving.value = false
  }
}

async function handleCreateBooking(payload) {
  saving.value = true
  try {
    const created = await createBooking(payload)
    await logAction(
      'Bookings',
      'Created booking',
      `${created.id} · ${created.clientName}`,
      `${created.service} on ${created.date}`
    )
    newBookingOpen.value = false
    toast.success(`Created booking ${created.id}.`)
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not create booking.')
  } finally {
    saving.value = false
  }
}

watch(
  [
    search,
    statusFilter,
    whereFilter,
    serviceFilter,
    timeOfDayFilter,
    dateFrom,
    dateTo
  ],
  ([q, st, wh, service, time, f, t]) => {
    router.replace({
      query: {
        ...route.query,
        q: q || undefined,
        status: st || undefined,
        where: wh || undefined,
        service: service || undefined,
        time: time || undefined,
        from: f || undefined,
        to: t || undefined
      }
    })
  }
)

onMounted(loadData)
</script>

<style scoped lang="scss">
// Values taken from legacy bookings.html
$green: #11703f;
$green-dark: #0f4d2e;
$ink: #0f4d2e;
$muted: #4a6354;
$line: #b9d1c1;

.bk-page {
  padding: 22px 28px 40px;
  color: $ink;
  font-family: Inter, system-ui, sans-serif;
}

/* header */
.bk-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}
.bk-accent {
  width: 28px;
  height: 3px;
  border-radius: 3px;
  background: #7c3aed;
  margin-bottom: 14px;
}
.bk-title {
  margin: 0;
  font-size: 40px;
  line-height: 1.1;
  font-weight: 800;
  color: $green;
  letter-spacing: 0;
}
.bk-sub {
  margin: 8px 0 0;
  font-size: 14px;
  color: $muted;
}
.bk-head-actions {
  display: flex;
  gap: 12px;
}

/* buttons */
.bk-btn {
  height: 46px;
  min-height: 46px;
  padding: 0 20px;
  border-radius: 12px;
  font-weight: 700;
  font-size: 14px;
}
.bk-head-actions .bk-btn--solid {
  height: 52px;
  padding: 0 26px;
}
.bk-toolbar .bk-btn--solid {
  padding: 0 28px;
}
.bk-btn--solid {
  background: $green;
  color: #fff;
}
.bk-btn--dark {
  background: $green-dark;
  color: #fff;
}
.bk-btn--outline {
  background: #fff;
  color: $green;
  border: 2px solid $green;
}

/* section title */
.bk-section {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 20px;
}
.bk-h2 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: $ink;
}
.bk-pending-badge {
  background: #faeebd;
  color: #7a4b00;
  font-size: 13px;
  font-weight: 700;
  padding: 6px 16px;
  border-radius: 99px;
}
.bk-hours {
  margin: 4px 0 14px;
  font-size: 14px;
  color: $muted;
}

/* toolbar */
.bk-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
.bk-spacer {
  flex: 1;
}
.bk-search {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 348px;
  max-width: 100%;
  height: 44px;
  padding: 0 14px;
  background: #fff;
  border: 2px solid $line;
  border-radius: 12px;
  color: $green;
  input {
    flex: 1;
    border: 0;
    outline: 0;
    background: transparent;
    font: inherit;
    font-size: 14px;
    color: $ink;
    &::placeholder {
      color: $muted;
    }
  }
  &:focus-within {
    border-color: $green;
  }
}
.bk-filter-btn {
  width: 44px;
  height: 44px;
  min-height: 44px;
  background: #fff;
  border: 2px solid $line;
  border-radius: 12px;
  color: $green;
}
.bk-menu {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 245px;
  padding: 14px;
  background: #fff;
  border: 1px solid $line;
  border-radius: 14px;
  box-shadow: 0 12px 30px rgb(15 77 46 / 14%);
  :deep(.q-field__control) {
    border-radius: 10px;
  }
}
.bk-menu-title {
  font-weight: 700;
  font-size: 13px;
}
.bk-dates {
  display: flex;
  align-items: center;
  gap: 10px;
}
.bk-to {
  font-weight: 700;
}
.bk-date {
  height: 44px;
  padding: 0 14px;
  border: 2px solid $line;
  border-radius: 12px;
  background: #fff;
  font: inherit;
  font-size: 14px;
  color: $ink;
  outline: 0;
  &:focus {
    border-color: $green;
  }
}

/* table */
.bk-table-wrap {
  background: #f8faf8;
  border: 2px solid $line;
  border-radius: 18px;
  overflow: hidden;
}
.bk-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
  th:first-child,
  td:first-child {
    min-width: 175px;
  }
  th {
    text-align: left;
    padding: 16px 20px;
    background: #dde9e0;
    color: $ink;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.3px;
    text-transform: uppercase;
  }
  td {
    padding: 22px 20px;
    border-top: 1px solid $line;
    vertical-align: middle;
    font-size: 14px;
    line-height: 1.25;
  }
}
.bk-row {
  cursor: pointer;
  transition: background 0.15s;
  &:hover {
    background: #e8f1ea;
  }
  &:focus-visible {
    outline: 2px solid $green;
    outline-offset: -2px;
  }
}
.is-pending-row {
  background: #fffbea;
  &:hover {
    background: #fff3cf;
  }
  td:first-child {
    box-shadow: inset 5px 0 0 #e0a100;
  }
}
.bk-name {
  font-weight: 700;
  font-size: 16px;
}
.bk-num {
  font-weight: 700;
}
.bk-when {
  strong {
    display: block;
    font-weight: 700;
  }
  span {
    color: $ink;
  }
}
.bk-empty {
  text-align: center;
  color: $muted;
  padding: 36px 20px !important;
}

/* status pills */
.bk-pill {
  display: inline-block;
  padding: 6px 16px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 700;
  &.is-pending {
    background: #faeebd;
    color: #7a4b00;
  }
  &.is-approved {
    background: #cfe8d5;
    color: $green;
  }
  &.is-completed {
    background: $green-dark;
    color: #fff;
  }
  &.is-closed {
    background: #e4e8e5;
    color: #555f59;
  }
}
.bk-reason {
  margin-top: 6px;
  font-size: 12px;
  color: $muted;
}

/* use the page font (Inter) instead of Quasar/app defaults */
.bk-title,
.bk-h2,
.bk-btn,
.bk-pending-badge,
.bk-pill,
.bk-table th {
  font-family: inherit;
}

@media (max-width: 900px) {
  .bk-page {
    padding: 16px;
  }
  .bk-title {
    font-size: 30px;
  }
  .bk-table-wrap {
    overflow-x: auto;
  }
  .bk-table {
    min-width: 900px;
  }
  .bk-dates {
    flex-wrap: wrap;
  }
}
@media (max-width: 560px) {
  .bk-head-actions {
    width: 100%;
    flex-wrap: wrap;
  }
  .bk-head-actions .bk-btn {
    flex: 1;
    padding: 0 12px;
  }
  .bk-section {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }
  .bk-dates {
    width: 100%;
  }
  .bk-date {
    min-width: 0;
    flex: 1;
  }
  .bk-toolbar > .bk-btn {
    width: 100%;
  }
}
@media print {
  .no-print {
    display: none !important;
  }
}
</style>
