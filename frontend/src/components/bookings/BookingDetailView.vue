<template>
  <section class="booking-detail">
    <header class="detail-header">
      <div class="detail-heading">
        <div class="detail-avatar"><q-icon name="person" size="32px" /></div>
        <div>
          <div class="detail-title-row">
            <h1>{{ booking.clientName }}</h1>
            <span :class="['detail-status', `is-${statusClass}`]">
              {{ booking.status }}
            </span>
          </div>
          <p>Client booking · {{ booking.clientId || booking.id }}</p>
        </div>
      </div>

      <div class="detail-actions">
        <q-btn
          outline
          no-caps
          color="primary"
          label="Back to bookings"
          icon="arrow_back"
          @click="emit('back')"
        />
        <template v-if="booking.status === 'Pending' && canRespond">
          <q-btn
            unelevated
            no-caps
            color="negative"
            label="Reject"
            icon="close"
            @click="emit('reject')"
          />
          <q-btn
            unelevated
            no-caps
            color="positive"
            label="Approve"
            icon="check"
            @click="emit('approve')"
          />
        </template>
        <template
          v-else-if="
            booking.status === 'Approved' &&
            canComplete &&
            hasCompletableAnimals
          "
        >
          <q-btn
            unelevated
            no-caps
            color="positive"
            label="Mark completed"
            icon="check"
            @click="emit('complete')"
          />
          <q-btn
            outline
            no-caps
            color="negative"
            label="Cancel"
            @click="emit('cancel')"
          />
        </template>
      </div>
    </header>

    <div class="detail-summary">
      <div class="summary-item">
        <span>Client ID</span>
        <strong>{{ booking.clientId || '—' }}</strong>
      </div>
      <div class="summary-item">
        <span>Full name</span>
        <strong>{{ booking.clientName }}</strong>
      </div>
      <div class="summary-item">
        <span>Service availed</span>
        <strong>{{ booking.service }}</strong>
      </div>
      <div class="summary-item">
        <span>Contact no.</span>
        <strong>{{ booking.contact || '—' }}</strong>
      </div>
      <div class="summary-item">
        <span>Date of visit</span>
        <strong>{{ whenDate(booking.date) }}</strong>
      </div>
      <div class="summary-item">
        <span>Visit type</span>
        <strong>
          {{ booking.where }} ·
          {{ booking.where === 'Clinic' ? 'Main Branch' : booking.location }}
        </strong>
      </div>
      <div class="summary-item">
        <span>Address</span>
        <strong>{{ booking.address || booking.location || '—' }}</strong>
      </div>
      <div class="summary-item">
        <span>Animals in this booking</span>
        <strong>{{ animals.length }}</strong>
      </div>
      <div class="summary-item">
        <span>Schedule</span>
        <strong>{{ formatHourRange(booking.hour) }}</strong>
      </div>
      <div v-if="booking.lotNo" class="summary-item">
        <span>Medicine lot number</span>
        <strong>{{ booking.lotNo }}</strong>
      </div>
    </div>

    <section class="animals-section">
      <h2>Animals in this booking</h2>
      <p
        >Only the animals registered to this client and included in this
        booking.</p
      >

      <div v-if="booking.status === 'Pending'" class="booking-review-note">
        Approve this booking before opening pet profiles or reviewing individual
        animals.
      </div>
      <div
        v-else-if="
          booking.status === 'Approved' &&
          animals.some(animal => animalStatusKey(animal.status) === 'pending')
        "
        class="booking-review-note"
      >
        Review every pending animal before completing the whole booking. Only
        approved animals can be completed.
      </div>

      <template v-if="animals.length">
        <div
          v-for="group in animalGroups"
          :key="group.key"
          class="animals-card"
        >
          <div class="animals-card-heading">
            <q-icon :name="group.icon" size="24px" />
            <div>
              <strong>{{ group.title }}</strong>
              <span>
                {{ group.animals.length }}
                {{ group.animals.length === 1 ? 'animal' : 'animals' }}
              </span>
            </div>
          </div>
          <div class="animals-table-wrap">
            <table class="animals-table">
              <thead>
                <tr>
                  <th>Animal</th>
                  <th>Species · Breed</th>
                  <th>Sex</th>
                  <th>Age</th>
                  <th>Tag no.</th>
                  <th>Date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="animal in group.animals"
                  :key="animal.id || animal.name"
                  :class="[
                    'animal-row',
                    { 'is-disabled': !animalProfilesEnabled }
                  ]"
                  :tabindex="animalProfilesEnabled ? 0 : undefined"
                  :role="animalProfilesEnabled ? 'button' : undefined"
                  :aria-disabled="!animalProfilesEnabled"
                  :aria-label="
                    animalProfilesEnabled
                      ? `View ${animal.name || animal.species || 'animal'} details`
                      : `${animal.name || animal.species || 'Animal'} profile is available after booking approval`
                  "
                  @click="openAnimal(animal)"
                  @keydown.enter="openAnimal(animal)"
                >
                  <td>
                    <span class="animal-avatar">{{
                      initials(animal.name || animal.species)
                    }}</span>
                    <strong>{{
                      animal.name || animal.species || 'Animal'
                    }}</strong>
                  </td>
                  <td>
                    {{ animal.species || '—' }} · {{ animal.breed || '—' }}
                  </td>
                  <td>{{ animal.sex || '—' }}</td>
                  <td>{{ animal.age || '—' }}</td>
                  <td>{{ animal.id || '—' }}</td>
                  <td>{{ whenDate(booking.date) }}</td>
                  <td>
                    <div class="animal-status-cell">
                      <span
                        :class="[
                          'animal-status',
                          `is-${animalStatusKey(animal.status)}`
                        ]"
                      >
                        {{ animalStatus(animal.status) }}
                      </span>
                      <q-btn
                        v-if="
                          isAnimalApproved(animal.status) && animalCanComplete
                        "
                        unelevated
                        no-caps
                        dense
                        color="positive"
                        icon="check"
                        label="Completed"
                        :loading="saving"
                        @click.stop="completeAnimal(animal)"
                      />
                    </div>
                  </td>
                </tr>
                <tr v-if="!group.animals.length">
                  <td colspan="7" class="text-center text-grey-7">
                    No {{ group.title.toLowerCase() }} in this booking
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
      <div v-else class="animals-empty"
        >No animals were attached to this booking.</div
      >

      <div v-if="booking.notes" class="detail-notes">
        <strong>Notes</strong>
        <p>{{ booking.notes }}</p>
      </div>
      <div v-if="booking.reason" class="detail-reason">
        <strong>{{
          booking.status === 'Cancelled' ? 'Cancellation reason' : 'Reason'
        }}</strong>
        <p>{{ booking.reason }}</p>
      </div>
    </section>

    <AnimalDetailModal
      :animal="selectedAnimal"
      :client="clientSummary"
      :review-mode="true"
      :service="booking.service"
      :lot-no="booking.lotNo"
      :can-respond="animalCanRespond"
      :can-complete="animalCanComplete"
      :saving="saving"
      @close="selectedAnimalId = ''"
      @approve="showAnimalApproveConfirmation"
      @reject="showAnimalRejectDialog"
      @complete="completeAnimal(selectedAnimal)"
    />

    <AppModal
      v-model="animalApproveConfirmOpen"
      title="Confirm animal approval"
      width="420px"
    >
      <div class="column items-center q-gutter-sm text-center q-py-md">
        <q-icon name="help" color="positive" size="56px" />
        <div class="text-h5 text-weight-bold text-positive">
          Approve {{ selectedAnimal?.name || 'this animal' }}?
        </div>
        <div class="vrms-muted">
          Do you really want to approve
          {{ selectedAnimal?.name || 'this animal' }}
          ({{ selectedAnimal?.species }} · {{ selectedAnimal?.breed }}) for
          {{ booking.service }}?
        </div>
      </div>
      <template #footer>
        <q-btn
          outline
          no-caps
          color="primary"
          label="Cancel"
          :disable="saving"
          @click="animalApproveConfirmOpen = false"
        />
        <q-btn
          unelevated
          no-caps
          color="positive"
          label="Yes, approve"
          :loading="saving"
          @click="confirmAnimalApproval"
        />
      </template>
    </AppModal>

    <AppModal
      v-model="animalRejectOpen"
      title="Reject this animal?"
      subtitle="Please tell us why you are rejecting this animal."
      width="560px"
    >
      <div v-if="selectedAnimal" class="animal-reject-summary">
        <strong>{{ selectedAnimal.name || selectedAnimal.species }}</strong>
        <span>
          {{ selectedAnimal.id }} · {{ selectedAnimal.species }} · Owner:
          {{ booking.clientName }}
        </span>
      </div>
      <div class="q-mt-md">
        <div class="animal-reject-label">Reason for rejecting</div>
        <div class="row q-gutter-xs">
          <q-chip
            v-for="reason in animalRejectReasons"
            :key="reason"
            clickable
            :outline="animalRejectReason !== reason"
            :color="animalRejectReason === reason ? 'positive' : 'primary'"
            @click="animalRejectReason = reason"
          >
            {{ reason }}
          </q-chip>
        </div>
        <q-input
          v-if="animalRejectReason === 'Other'"
          v-model="animalRejectOtherText"
          class="q-mt-md"
          outlined
          type="textarea"
          rows="3"
          maxlength="200"
          counter
          label="Specify the reason"
          placeholder="Write the reason here..."
        />
      </div>
      <template #footer>
        <q-btn
          outline
          no-caps
          color="primary"
          label="Cancel"
          :disable="saving"
          @click="animalRejectOpen = false"
        />
        <q-btn
          unelevated
          no-caps
          color="negative"
          label="Reject"
          :loading="saving"
          :disable="!canConfirmAnimalRejection"
          @click="confirmAnimalRejection"
        />
      </template>
    </AppModal>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import AnimalDetailModal from '@/components/client-records/AnimalDetailModal.vue'
import AppModal from '@/components/shared/AppModal.vue'
import { formatHourRange } from '@/utils/formatters'

const props = defineProps({
  booking: { type: Object, required: true },
  canRespond: { type: Boolean, default: false },
  canComplete: { type: Boolean, default: false },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits([
  'back',
  'approve',
  'reject',
  'complete',
  'cancel',
  'animal-action'
])

const selectedAnimalId = ref('')
const animalApproveConfirmOpen = ref(false)
const animalRejectOpen = ref(false)
const animalRejectReason = ref('')
const animalRejectOtherText = ref('')
const animalRejectReasons = [
  'Slot unavailable',
  'Incomplete info',
  'Duplicate',
  'Other'
]
const animals = computed(() =>
  Array.isArray(props.booking.animals) ? props.booking.animals : []
)
const animalCanRespond = computed(
  () =>
    props.canRespond &&
    props.booking.status === 'Approved' &&
    !['Rejected', 'Cancelled', 'Completed'].includes(props.booking.status)
)
const animalProfilesEnabled = computed(
  () => props.booking.status === 'Approved'
)
const animalCanComplete = computed(
  () => props.canComplete && props.booking.status === 'Approved'
)
const hasCompletableAnimals = computed(
  () =>
    animals.value.length > 0 &&
    animals.value.every(animal =>
      ['approved', 'rejected', 'completed'].includes(
        animalStatusKey(animal.status)
      )
    ) &&
    animals.value.some(animal => animalStatusKey(animal.status) === 'approved')
)
const selectedAnimal = computed(
  () =>
    animals.value.find(animal => animal.id === selectedAnimalId.value) || null
)
const clientSummary = computed(() => ({
  id: props.booking.clientId,
  name: props.booking.clientName
}))
const canConfirmAnimalRejection = computed(
  () =>
    Boolean(animalRejectReason.value) &&
    (animalRejectReason.value !== 'Other' ||
      Boolean(animalRejectOtherText.value.trim())) &&
    !props.saving
)
const animalGroups = computed(() => [
  {
    key: 'pet',
    title: 'Pet',
    icon: 'pets',
    animals: animals.value.filter(animal => animal.category !== 'livestock')
  },
  {
    key: 'livestock',
    title: 'Livestock',
    icon: 'home',
    animals: animals.value.filter(animal => animal.category === 'livestock')
  }
])
const statusClass = computed(() => props.booking.status.toLowerCase())

function whenDate(date) {
  if (!date) return '—'
  return new Date(`${date}T00:00:00`).toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    year: 'numeric'
  })
}

function initials(name) {
  return String(name || 'A')
    .trim()
    .charAt(0)
    .toUpperCase()
}

function animalStatus(status) {
  const key = animalStatusKey(status)
  return (
    {
      approved: 'Approved',
      completed: 'Completed',
      rejected: 'Rejected'
    }[key] || 'Pending approval'
  )
}

function animalStatusKey(status) {
  const key = String(status || 'pending')
    .trim()
    .toLowerCase()
  if (key === 'pending approval') return 'pending'
  return key
}

function isAnimalApproved(status) {
  return animalStatusKey(status) === 'approved'
}

function openAnimal(animal) {
  if (!animalProfilesEnabled.value) return
  selectedAnimalId.value = animal.id
}

function showAnimalApproveConfirmation() {
  if (
    !props.canRespond ||
    animalStatusKey(selectedAnimal.value?.status) !== 'pending'
  ) {
    return
  }
  animalApproveConfirmOpen.value = true
}

function confirmAnimalApproval() {
  if (!selectedAnimal.value || !props.canRespond || props.saving) return
  emit('animal-action', {
    animalId: selectedAnimal.value.id,
    status: 'Approved'
  })
  animalApproveConfirmOpen.value = false
}

function showAnimalRejectDialog() {
  if (
    !props.canRespond ||
    animalStatusKey(selectedAnimal.value?.status) !== 'pending'
  ) {
    return
  }
  animalRejectReason.value = ''
  animalRejectOtherText.value = ''
  animalRejectOpen.value = true
}

function confirmAnimalRejection() {
  if (!selectedAnimal.value || !canConfirmAnimalRejection.value) return
  emit('animal-action', {
    animalId: selectedAnimal.value.id,
    status: 'Rejected',
    reason:
      animalRejectReason.value === 'Other'
        ? animalRejectOtherText.value.trim()
        : animalRejectReason.value
  })
  animalRejectOpen.value = false
}

function completeAnimal(animal) {
  if (
    !animal ||
    !animalCanComplete.value ||
    !isAnimalApproved(animal.status) ||
    props.saving
  ) {
    return
  }
  emit('animal-action', { animalId: animal.id, status: 'Completed' })
}
</script>

<style scoped lang="scss">
$green: #11703f;
$green-dark: #0f4d2e;
$muted: #4a6354;
$line: #c9ded0;

.booking-detail {
  color: $green-dark;
}

.detail-header,
.detail-heading,
.detail-title-row,
.detail-actions {
  display: flex;
  align-items: center;
}

.detail-header {
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 24px;
}

.detail-heading {
  gap: 14px;
  min-width: 0;
}

.detail-avatar {
  display: grid;
  width: 62px;
  height: 62px;
  flex: 0 0 62px;
  place-items: center;
  border-radius: 18px;
  background: #e0ece3;
  color: #594486;
}

.detail-title-row {
  flex-wrap: wrap;
  gap: 12px;
}

h1 {
  margin: 0;
  color: $green;
  font-size: clamp(26px, 3vw, 40px);
  font-weight: 800;
  line-height: 1.1;
}

.detail-heading p,
.animals-section > p {
  margin: 5px 0 0;
  color: $muted;
}

.detail-status,
.animal-status {
  display: inline-flex;
  align-items: center;
  padding: 6px 14px;
  border-radius: 999px;
  background: #faeebd;
  color: #7a4b00;
  font-size: 13px;
  font-weight: 700;
  white-space: nowrap;
}

.detail-status.is-approved {
  background: #cfe8d5;
  color: $green;
}

.detail-status.is-completed {
  background: $green-dark;
  color: #fff;
}

.detail-status.is-cancelled,
.detail-status.is-rejected {
  background: #e4e8e5;
  color: #555f59;
}

.detail-actions {
  justify-content: flex-end;
  gap: 8px;
  flex-wrap: wrap;
}

.detail-summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 26px 36px;
  padding: 26px 30px;
  border-radius: 22px;
  background: #e0ece3;
}

.summary-item {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 4px;
}

.summary-item span {
  color: $muted;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
}

.summary-item strong {
  overflow-wrap: anywhere;
  font-size: 17px;
  font-weight: 700;
}

.animals-section {
  margin-top: 24px;
}

.animals-section h2 {
  margin: 0;
  color: $green;
  font-size: 21px;
  font-weight: 800;
}

.animals-card {
  margin-top: 16px;
  padding: 16px;
  border-radius: 22px;
  background: #e0ece3;
}

.booking-review-note {
  margin-top: 16px;
  padding: 14px 16px;
  border: 1px solid #e6d89c;
  border-radius: 14px;
  background: #fff9df;
  color: #684f16;
}

.animals-card-heading {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
  color: $green;
}

.animals-card-heading div {
  display: flex;
  flex-direction: column;
}

.animals-card-heading span {
  color: $muted;
  font-size: 13px;
}

.animals-table-wrap {
  overflow-x: auto;
}

.animals-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0 8px;
  font-size: 14px;
}

.animals-table th {
  padding: 5px 12px;
  color: $muted;
  font-size: 11px;
  text-align: left;
  text-transform: uppercase;
  white-space: nowrap;
}

.animals-table td {
  padding: 12px;
  background: #f7faf7;
  white-space: nowrap;
}

.animals-table td:first-child {
  border-radius: 14px 0 0 14px;
}

.animals-table td:last-child {
  border-radius: 0 14px 14px 0;
}

.animal-row:not(.is-disabled) {
  cursor: pointer;
}

.animal-row:not(.is-disabled):hover td {
  background: #fff;
}

.animal-row:not(.is-disabled):focus-visible {
  outline: 2px solid $green;
  outline-offset: 2px;
}

.animal-row.is-disabled {
  cursor: not-allowed;
  opacity: 0.72;
}

.animals-table td:first-child {
  display: flex;
  align-items: center;
  gap: 9px;
}

.animal-avatar {
  display: grid;
  width: 30px;
  height: 30px;
  place-items: center;
  border-radius: 50%;
  background: #cfe8d5;
  color: $green;
  font-weight: 800;
}

.animal-status {
  padding: 6px 12px;
}

.animal-status.is-approved {
  background: #cfe8d5;
  color: $green;
}

.animal-status.is-completed {
  background: $green-dark;
  color: #fff;
}

.animal-status.is-rejected {
  background: #fde2e2;
  color: #a51d1d;
}

.animal-status-cell {
  display: flex;
  align-items: center;
  gap: 8px;
}

.animal-reject-summary {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px 16px;
  border: 1px solid #efb8b8;
  border-radius: 14px;
  background: #fff0f0;
  color: $green-dark;
}

.animal-reject-label {
  margin-bottom: 8px;
  color: $muted;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
}

.animals-empty,
.detail-notes,
.detail-reason {
  margin-top: 16px;
  padding: 16px;
  border: 1px solid $line;
  border-radius: 16px;
  color: $muted;
}

.detail-notes p,
.detail-reason p {
  margin: 5px 0 0;
  white-space: pre-wrap;
}

.detail-reason {
  border-color: #efc8c8;
  color: #9c2525;
}

@media (max-width: 900px) {
  .detail-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .detail-actions {
    justify-content: flex-start;
  }

  .detail-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    padding: 20px;
  }
}

@media (max-width: 560px) {
  .detail-summary {
    grid-template-columns: 1fr;
  }
}
</style>
