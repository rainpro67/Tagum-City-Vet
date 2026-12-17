<template>
  <q-page class="events-page" :class="{ 'is-list-view': !verifyViewOpen && !detailViewOpen && !reviewViewOpen }">
    <!-- ── VERIFY CLIENT ID SUB-VIEW ─────────────────────────────────────── -->
    <template v-if="verifyViewOpen">
      <header class="ev-head">
        <div>
          <div class="ev-accent-bar" />
          <h1>Verify Client ID</h1>
          <p>Type the client's ID or scan their QR code to check their event registration, then approve or complete it.</p>
        </div>
        <div class="ev-actions">
          <button type="button" class="ev-btn ev-btn-outline" @click="closeVerifyView">
            ← Back
          </button>
        </div>
      </header>

      <section class="verify-card">
        <div class="verify-hero">
          <div class="verify-icon-box">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="3" y="5" width="18" height="14" rx="2" />
              <circle cx="9" cy="12" r="2.2" />
              <path d="M14 10h4M14 14h3" />
            </svg>
          </div>
          <h2>Enter Client ID</h2>
          <p>Type the ID on the client's registration slip or pet card.</p>

          <form class="verify-form" @submit.prevent="runVerifyClient">
            <label for="ev-verify-input">CLIENT OR PET ID</label>
            <div class="verify-input-row">
              <input
                id="ev-verify-input"
                v-model.trim="verifyQuery"
                type="text"
                placeholder="CL-2026-0002"
                autocomplete="off"
              />
              <button type="submit" class="ev-btn ev-btn-primary verify-submit" :disabled="verifyLoading">
                {{ verifyLoading ? 'Checking...' : 'Verify' }}
              </button>
            </div>
            <div class="verify-hint">Checks all events</div>
          </form>

          <div class="verify-divider" />

          <p class="verify-qr-tip">
            <span aria-hidden="true">📱</span>
            <strong>Using a phone?</strong> You can scan the QR code instead.
          </p>
          <button type="button" class="ev-btn ev-btn-outline" @click="openQrScanner">
            Scan QR code with camera
          </button>
        </div>

        <div v-if="verifyError" class="verify-alert is-error">
          {{ verifyError }}
        </div>

        <div v-if="verifyResult" class="verify-result">
          <div v-if="!verifyResult.found" class="verify-alert is-empty">
            No client or pet found matching <strong>{{ verifyQuery }}</strong>.
          </div>

          <template v-else>
            <div class="vr-client-banner">
              <div>
                <div class="vr-kicker">VERIFIED CLIENT</div>
                <h3>{{ verifyResult.client.name }}</h3>
                <div class="vr-meta">
                  <span>{{ verifyResult.client.client_code }}</span>
                  <span>•</span>
                  <span>{{ verifyResult.client.contact || 'No contact number' }}</span>
                  <span v-if="verifyResult.client.address || verifyResult.client.barangay">•</span>
                  <span v-if="verifyResult.client.address || verifyResult.client.barangay">
                    {{ verifyResult.client.address || verifyResult.client.barangay }}
                  </span>
                </div>
              </div>
              <div class="vr-count-pill">
                {{ verifyRegistrations.length }} registration{{ verifyRegistrations.length === 1 ? '' : 's' }}
              </div>
            </div>

            <div v-if="verifyResult.client.animals?.length" class="vr-animals">
              <span class="vr-animals-label">Registered Animals:</span>
              <span
                v-for="a in verifyResult.client.animals"
                :key="a.id"
                class="vr-animal-chip"
              >
                {{ a.name }} ({{ a.species }} · {{ a.animal_code }})
              </span>
            </div>

            <div v-if="verifyRegistrations.length" class="vr-list">
              <article
                v-for="reg in verifyRegistrations"
                :key="reg.id"
                class="vr-item"
                :class="{ 'is-pending': reg.status === 'Pending' }"
              >
                <div class="vr-item-main">
                  <div class="vr-item-top">
                    <strong>{{ reg.event?.title || 'Event' }}</strong>
                    <span class="ev-type-pill">{{ eventTypeLabel(reg.event) }}</span>
                    <span class="reg-status-pill" :class="regStatusClass(reg.status)">
                      {{ reg.status }}
                    </span>
                  </div>
                  <div class="vr-item-sub">
                    <span>{{ formatShortDate(reg.event?.event_date) }}</span>
                    <span v-if="reg.event?.time_window"> · {{ reg.event.time_window }}</span>
                    <span v-if="reg.event?.location"> · {{ reg.event.location }}</span>
                    <span> · {{ (reg.animals || []).length || (reg.animal_ids || []).length || 0 }} animal(s)</span>
                  </div>
                  <div v-if="reg.animals?.length" class="vr-reg-pets">
                    Pets: {{ reg.animals.map((a) => `${a.name} (${a.species})`).join(', ') }}
                  </div>
                  <div v-if="reg.rejection_reason" class="vr-reject-note">
                    Reason: {{ reg.rejection_reason }}
                  </div>
                </div>

                <div class="vr-item-actions">
                  <button
                    v-if="reg.status === 'Pending' && reg.event?.status === 'Ongoing'"
                    type="button"
                    class="ev-btn ev-btn-primary ev-btn-sm"
                    :disabled="actionBusy"
                    @click="updateVerifyRegStatus(reg, 'Approved')"
                  >
                    Approve
                  </button>
                  <button
                    v-if="reg.status === 'Approved' && reg.event?.status === 'Ongoing'"
                    type="button"
                    class="ev-btn ev-btn-teal ev-btn-sm"
                    :disabled="actionBusy"
                    @click="updateVerifyRegStatus(reg, 'Completed')"
                  >
                    Completed
                  </button>
                  <button
                    v-if="reg.status === 'Pending' && reg.event?.status === 'Ongoing'"
                    type="button"
                    class="ev-btn ev-btn-danger-outline ev-btn-sm"
                    :disabled="actionBusy"
                    @click="openReviewModal(reg, 'reject', reg.event_id)"
                  >
                    Reject
                  </button>
                  <button
                    v-if="reg.event"
                    type="button"
                    class="ev-btn ev-btn-outline ev-btn-sm"
                    @click="openEventFromVerify(reg.event)"
                  >
                    Open Event
                  </button>
                </div>
              </article>
            </div>
            <div v-else class="verify-alert is-empty">
              This client has no event registrations yet.
            </div>
          </template>
        </div>
      </section>
    </template>

    <!-- ── REGISTRATION DETAIL (REVIEW) SUB-VIEW ────────────────────────── -->
    <template v-else-if="reviewViewOpen && reviewTarget">
      <header class="ev-head ev-detail-head">
        <div class="ed-title-wrap">
          <div class="rd-avatar-box" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <circle cx="12" cy="8.2" r="3.6" />
              <path d="M5.5 19.5c.7-3.4 3.4-5.2 6.5-5.2s5.8 1.8 6.5 5.2" />
            </svg>
          </div>
          <div>
            <div class="rd-name-row">
              <h1>{{ reviewTarget.client?.name || 'Client' }}</h1>
              <span class="reg-status-pill" :class="regStatusClass(reviewTarget.status)">
                {{ reviewTarget.status }}
              </span>
            </div>
            <p>{{ reviewEventTitle }} · {{ reviewTarget.client?.client_code || '—' }}</p>
          </div>
        </div>
        <div class="ev-actions">
          <button type="button" class="ev-btn ev-btn-outline" @click="closeReviewView">
            ← Back to event
          </button>
          <template v-if="reviewTarget.status === 'Pending' && reviewEventIsLive">
            <button
              type="button"
              class="ev-btn ev-btn-danger"
              :disabled="actionBusy"
              @click="openRejectReasonModal"
            >
              ✕ Reject
            </button>
            <button
              type="button"
              class="ev-btn ev-btn-primary"
              :disabled="actionBusy"
              @click="saveRegDecision('Approved')"
            >
              ✓ Approve
            </button>
          </template>
          <template v-else-if="reviewTarget.status === 'Approved' && reviewEventIsLive">
            <button
              type="button"
              class="ev-btn ev-btn-danger-outline"
              :disabled="actionBusy"
              @click="saveRegDecision('Cancelled')"
            >
              Mark No-Show
            </button>
            <button
              type="button"
              class="ev-btn ev-btn-primary"
              :disabled="actionBusy"
              @click="askRegistration('Completed')"
            >
              ✓ Mark Completed
            </button>
          </template>
        </div>
      </header>

      <!-- 3x2 Client Registration Summary Card -->
      <section class="ed-summary-card">
  <div class="ed-summary-cell"><span class="ed-label">CLIENT ID</span><strong class="ed-val">{{ reviewTarget.client?.client_code || '—' }}</strong></div>
  <div class="ed-summary-cell"><span class="ed-label">FULL NAME</span><strong class="ed-val">{{ reviewTarget.client?.name || '—' }}</strong></div>
  <div class="ed-summary-cell"><span class="ed-label">EVENT</span><strong class="ed-val">{{ reviewEventTitle }}</strong></div>

  <div class="ed-summary-cell"><span class="ed-label">CONTACT NO.</span><strong class="ed-val">{{ reviewTarget.client?.contact || '—' }}</strong></div>
  <div class="ed-summary-cell"><span class="ed-label">EVENT DATE</span><strong class="ed-val">{{ formatShortDate(reviewEvent?.event_date) }}</strong></div>
  <div class="ed-summary-cell"><span class="ed-label">EVENT TYPE</span><strong class="ed-val">{{ eventTypeLabel(reviewEvent) }}</strong></div>

  <div class="ed-summary-cell"><span class="ed-label">ADDRESS</span><strong class="ed-val">{{ formatClientAddress(reviewTarget.client) }}</strong></div>
  <div class="ed-summary-cell"><span class="ed-label">ANIMALS IN THIS EVENT</span><strong class="ed-val">{{ (reviewTarget.animals || []).length || (reviewTarget.animal_ids || []).length || 0 }}</strong></div>
  <div class="ed-summary-cell"><span class="ed-label">SCHEDULE</span><strong class="ed-val">{{ reviewEvent?.time_window || '—' }}</strong></div>
</section>
      <!-- Decision Status Banner -->
      <section
        class="rd-decision-banner"
        :class="{
          'is-waiting': reviewTarget.status === 'Pending' || reviewTarget.status === 'Rejected' || reviewTarget.status === 'Cancelled',
          'is-approved': reviewTarget.status === 'Approved' || reviewTarget.status === 'Completed',
        }"
      >
        <template v-if="reviewTarget.status === 'Pending'">
          <strong>Waiting for your decision</strong>
          <p v-if="reviewEventIsLive">Press Approve or Reject at the top.</p>
          <p v-else>Start this event first before approving or rejecting registrations.</p>
        </template>
        <template v-else-if="reviewTarget.status === 'Approved'">
          <strong>Approved</strong>
          <p v-if="reviewEventIsLive">Press Mark Completed once served, or Mark No-Show if the client did not attend.</p>
          <p v-else>This registration was approved for the event.</p>
        </template>
        <template v-else-if="reviewTarget.status === 'Completed'">
          <strong>Completed</strong>
          <p>Client's animals were served in this event.</p>
        </template>
        <template v-else>
          <strong>{{ reviewTarget.status }}</strong>
          <p>{{ reviewTarget.rejection_reason ? `Reason: ${reviewTarget.rejection_reason}` : 'No longer active in this event.' }}</p>
        </template>
      </section>

      <!-- Animals Registered in This Event -->
      <section class="rd-animals-sec">
        <div class="rd-animals-head">
  <h2>Animals in this event</h2>
  <p>Only the animals {{ reviewTarget.client?.name || 'the client' }} registered in this event. Click an animal to review, approve or reject it.</p>
</div>

        <!-- Pet Group Card -->
        <div class="rd-group-card">
          <div class="rd-group-top">
            <div class="rd-group-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <ellipse cx="6.2" cy="11.2" rx="1.8" ry="2.3" />
                <ellipse cx="9.8" cy="6.8" rx="1.8" ry="2.3" />
                <ellipse cx="14.2" cy="6.8" rx="1.8" ry="2.3" />
                <ellipse cx="17.8" cy="11.2" rx="1.8" ry="2.3" />
                <path d="M12 11.5c-2.7 0-5 2.8-5 5.1 0 1.5 1.1 2.4 2.5 2.4.9 0 1.6-.4 2.5-.4s1.6.4 2.5.4c1.4 0 2.5-.9 2.5-2.4 0-2.3-2.3-5.1-5-5.1z" />
              </svg>
            </div>
            <div>
              <h3>Pet</h3>
              <span>{{ reviewPetAnimals.length }} {{ reviewPetAnimals.length === 1 ? 'animal' : 'animals' }}</span>
            </div>
          </div>

          <div v-if="reviewPetAnimals.length" class="rd-animal-cols">
  <span>ANIMAL</span>
  <span>SPECIES · BREED</span>
  <span>SEX</span>
  <span>AGE</span>
  <span>TAG NO.</span>
  <span>DATE</span>
  <span>STATUS</span>
</div>

          <div v-if="!reviewPetAnimals.length" class="rd-animal-empty">
  No pets registered
</div>
          <div v-else class="rd-animal-rows">
            <button
              v-for="animal in reviewPetAnimals"
              :key="animal.id"
              type="button"
              class="rd-animal-row"
              @click="openAnimalRecords(animal)"
            >
              <div class="rd-animal-name">
                <i aria-hidden="true">{{ initialLetter(animal.name) }}</i>
                <strong>{{ animal.name }}</strong>
              </div>
              <div>{{ animal.species }}{{ animal.breed ? ` · ${animal.breed}` : '' }}</div>
              <div>{{ formatSex(animal.sex) }}</div>
              <div>{{ animal.age_label || '—' }}</div>
              <div>{{ animal.animal_code || '—' }}</div>
              <div>{{ formatShortDate(reviewEvent?.event_date) }}</div>
<div>
  <span class="reg-status-pill" :class="regStatusClass(animalStatus(animal))">
    {{ animalStatusLabel(animal) }}
  </span>
</div>
            </button>
          </div>
        </div>

        <!-- Livestock Group Card -->
        <div class="rd-group-card">
          <div class="rd-group-top">
            <div class="rd-group-icon is-livestock" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <path d="M3.5 11 12 4.5 20.5 11v8.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1z" />
                <path d="M9.5 20.5V14h5v6.5" />
              </svg>
            </div>
            <div>
              <h3>Livestock</h3>
              <span>{{ reviewLivestockAnimals.length }} {{ reviewLivestockAnimals.length === 1 ? 'animal' : 'animals' }}</span>
            </div>
          </div>

          <div v-if="reviewLivestockAnimals.length" class="rd-animal-cols">
            <span>ANIMAL</span>
            <span>SPECIES · BREED</span>
            <span>SEX</span>
            <span>AGE</span>
            <span>TAG NO.</span>
  <span>DATE</span>
            <span>STATUS</span>

          </div>

          <div v-if="!reviewLivestockAnimals.length" class="rd-animal-empty">
            No livestock registered
          </div>
          <div v-else class="rd-animal-rows">
            <button
              v-for="animal in reviewLivestockAnimals"
              :key="animal.id"
              type="button"
              class="rd-animal-row"
              @click="openAnimalRecords(animal)"
            >
              <div class="rd-animal-name">
                <i aria-hidden="true">{{ initialLetter(animal.name) }}</i>
                <strong>{{ animal.name }}</strong>
              </div>
              <div>{{ animal.species }}{{ animal.breed ? ` · ${animal.breed}` : '' }}</div>
              <div>{{ formatSex(animal.sex) }}</div>
              <div>{{ animal.age_label || '—' }}</div>
              <div>{{ animal.animal_code || '—' }}</div>
              <div>{{ formatShortDate(reviewEvent?.event_date) }}</div>
<div>
  <span class="reg-status-pill" :class="regStatusClass(animalStatus(animal))">
    {{ animalStatusLabel(animal) }}
  </span>
</div>
            </button>
          </div>
        </div>
      </section>
    </template>

    <!-- ── EVENT DETAIL SUB-VIEW ─────────────────────────────────────────── -->
    <template v-else-if="detailViewOpen && detailEvent">
      <header class="ev-head ev-detail-head">
        <div class="ed-title-wrap">
          <div class="ed-cal-box">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="3" y="4" width="18" height="17" rx="2.5" />
              <path d="M8 2v4M16 2v4M3 9h18M9 14l2 2 4-4" />
            </svg>
          </div>
          <div>
            <h1>{{ detailEvent.title }}</h1>
            <p>Event information · {{ eventTypeLabel(detailEvent) }}</p>
          </div>
        </div>
        <div class="ev-actions">
          <button type="button" class="ev-btn ev-btn-outline" @click="closeDetailView">
            ← Back to Events
          </button>
        </div>
      </header>

      <!-- 3x2 Summary Info Card -->
      <section class="ed-summary-card">
        <div class="ed-summary-cell">
          <span class="ed-label">EVENT TYPE</span>
          <strong class="ed-val">{{ eventTypeLabel(detailEvent) }}</strong>
        </div>
        <div class="ed-summary-cell">
          <span class="ed-label">SCHEDULE</span>
          <strong class="ed-val">
            {{ formatShortDate(detailEvent.event_date) }}
            <template v-if="detailEvent.time_window"> · {{ detailEvent.time_window }}</template>
          </strong>
        </div>
        <div class="ed-summary-cell">
          <span class="ed-label">LOCATION</span>
          <strong class="ed-val">{{ detailEvent.location || detailEvent.barangay || '—' }}</strong>
        </div>

        <div class="ed-summary-cell">
          <span class="ed-label">STATUS</span>
          <div>
            <span class="ev-status-pill" :class="eventStatusClass(detailEvent.status)">
              {{ eventStatusLabel(detailEvent.status) }}
            </span>
          </div>
        </div>
        <div class="ed-summary-cell">
          <span class="ed-label">VETERINARIAN</span>
          <strong class="ed-val">{{ detailEvent.veterinarian || '—' }}</strong>
        </div>
        <div class="ed-summary-cell">
          <span class="ed-label">MEDICINE LOT NO.</span>
          <strong class="ed-val">
            {{ detailEvent.medicine_lot_no || '—' }}
            <template v-if="detailEvent.medicine_lot_no"> ({{ medicineCategoryLabel(detailEvent) }})</template>
          </strong>
        </div>
      </section>

      <!-- Live / Pending / Ended Lock & Action Banner -->
      <section class="ed-status-banner">
        <div class="ed-banner-text">
          <template v-if="detailEvent.status === 'Ongoing'">
            <span class="ed-lock-ico" aria-hidden="true">🔒</span>
            <span>
              <strong>This event is live.</strong>
              Edit and Delete are locked because clients can already see it. Click a person below to approve them. When the event is over, press <strong>End event</strong>.
            </span>
          </template>
          <template v-else-if="detailEvent.status === 'Upcoming'">
            <span class="ed-lock-ico" aria-hidden="true">🕒</span>
            <span>
              <strong>This event is pending.</strong>
              It stays hidden from clients until you press <strong>Start event</strong>. You can still edit or delete it.
            </span>
          </template>
          <template v-else>
            <span class="ed-lock-ico" aria-hidden="true">✔</span>
            <span>
              <strong>This event is {{ eventStatusLabel(detailEvent.status).toLowerCase() }}.</strong>
              Registration statuses are preserved for records.
            </span>
          </template>
        </div>

        <div class="ed-banner-actions">
          <button
            v-if="detailEvent.status === 'Ongoing'"
            type="button"
            class="ed-chip-btn is-locked-del"
            title="Locked while event is live"
            @click="notifyLocked"
          >
            🔒 Delete
          </button>
          <button
            v-else-if="detailEvent.status === 'Upcoming' || detailEvent.status === 'Cancelled'"
            type="button"
            class="ev-btn ev-btn-danger-outline ev-btn-sm"
            :disabled="actionBusy"
            @click="confirmDeleteOpen = true"
          >
            Delete
          </button>

          <button
            v-if="detailEvent.status === 'Ongoing'"
            type="button"
            class="ed-chip-btn is-locked-edit"
            title="Locked while event is live"
            @click="notifyLocked"
          >
            🔒 Edit
          </button>
          <button
            v-else-if="detailEvent.status === 'Upcoming'"
            type="button"
            class="ev-btn ev-btn-outline ev-btn-sm"
            @click="openEditEventModal(detailEvent)"
          >
            Edit
          </button>

          <button
            v-if="detailEvent.status === 'Upcoming'"
            type="button"
            class="ev-btn ev-btn-primary ev-btn-sm"
            :disabled="actionBusy"
            @click="startEvent"
          >
            ▶ Start event
          </button>
          <button
            v-else-if="detailEvent.status === 'Ongoing'"
            type="button"
            class="ev-btn ev-btn-primary ev-btn-sm"
            :disabled="actionBusy"
            @click="endModalOpen = true"
          >
            ■ End event
          </button>
        </div>
      </section>

      <!-- Registered Persons Header & Filters -->
      <section class="ed-reg-bar">
        <div class="ed-reg-left">
          <h2>Registered Persons</h2>
          <span class="ed-pill is-slots">
            {{ detailCounts.taken }} / {{ detailEvent.slots || 0 }} slots taken
          </span>
          <span v-if="detailCounts.pending > 0" class="ed-pill is-pending">
            {{ detailCounts.pending }} waiting for your decision
          </span>
        </div>

        <div class="ed-reg-filters">
          <input
            v-model="regFilters.q"
            type="text"
            class="ed-reg-search"
            placeholder="Search name, ID, address, status..."
            @input="debouncedLoadRegistrations"
          />
          <select
            v-model="regFilters.status"
            class="ed-reg-select"
            @change="regPage = 1; loadRegistrations()"
          >
            <option value="all">All statuses</option>
            <option value="Pending">Pending</option>
            <option value="Approved">Approved</option>
            <option value="Completed">Completed</option>
            <option value="Rejected">Rejected</option>
            <option value="Cancelled">Cancelled</option>
          </select>
          <select
            v-model="regFilters.animal"
            class="ed-reg-select"
            @change="regPage = 1; loadRegistrations()"
          >
            <option value="all">All animals</option>
            <option v-for="sp in detailAnimalOptions" :key="sp" :value="sp">
              {{ sp }}
            </option>
          </select>
        </div>
      </section>

      <!-- Registered Persons Table -->
      <section class="ev-table-card ed-table-card">
        <div class="ev-table-scroll">
          <table class="ev-table">
            <thead>
              <tr>
                <th>#</th>
                <th>CLIENT ID</th>
                <th>FULL NAME</th>
                <th>CONTACT NO.</th>
                <th>ADDRESS</th>
                <th>ANIMALS</th>
                <th>DATE REGISTERED</th>
                <th>STATUS</th>
                <th>ACTION</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="regLoading">
                <td colspan="9" class="ev-empty-cell">Loading registered persons...</td>
              </tr>
              <tr v-else-if="!regRows.length">
                <td colspan="9" class="ev-empty-cell">No registrations match your filters.</td>
              </tr>
              <tr
                v-for="(reg, idx) in regPagedRows"
                :key="reg.id"
                class="ev-row"
                :class="{ 'is-live': reg.status === 'Pending' }"
                @click="openReviewModal(reg, 'view', detailEvent.id)"
              >
                <td class="col-num">{{ regStartIndex + idx + 1 }}</td>
                <td class="col-mono">{{ reg.client?.client_code || '—' }}</td>
                <td class="col-name">{{ reg.client?.name || '—' }}</td>
                <td>{{ reg.client?.contact || '—' }}</td>
                <td class="col-addr">{{ formatClientAddress(reg.client) }}</td>
                <td class="col-count">{{ (reg.animals || []).length || (reg.animal_ids || []).length || 0 }}</td>
                <td>{{ formatShortDate(reg.registered_at || reg.created_at) }}</td>
                <td>
                  <span class="reg-status-pill" :class="regStatusClass(reg.status)">
                    {{ reg.status }}
                  </span>
                </td>
                <td @click.stop>
                  <button
                    type="button"
                    class="ev-review-btn"
                    @click="openReviewModal(reg, 'view', detailEvent.id)"
                  >
                    Review
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="ev-pager">
    <span>Records per page:</span>
    <select v-model.number="regPerPage" aria-label="Records per page" @change="regPage = 1">
      <option v-for="n in perPageOptions" :key="n" :value="n">{{ n === 0 ? 'All' : n }}</option>
    </select>
    <span class="ev-pager-range">{{ regRangeText }}</span>
    <button type="button" class="ev-pager-btn" :disabled="regPage <= 1" aria-label="Previous page" @click="regPage--">‹</button>
    <button type="button" class="ev-pager-btn" :disabled="regPage >= regTotalPages" aria-label="Next page" @click="regPage++">›</button>
  </div>
      </section>
    </template>

    <!-- ── MAIN EVENTS LIST VIEW ─────────────────────────────────────────── -->
    <template v-else>
      <header class="ev-head">
        <div>
          <div class="ev-accent-bar" />
          <h1>Events</h1>
          <p>Click an event to open it. New events stay hidden from clients until you press Start.</p>
        </div>
        <div class="ev-actions">
          <button type="button" class="ev-btn ev-btn-outline" @click="openVerifyView">
            <span class="ev-id-badge" aria-hidden="true">🪪</span>
            Check Client ID
          </button>
          <button type="button" class="ev-btn ev-btn-primary" @click="openCreateEventModal">
            + New Event
          </button>
        </div>
      </header>

      <section class="ev-search-block">
        <div class="ev-search-title">Search Events</div>
        <div class="ev-toolbar">
          <div class="ev-search-wrap">
            <input
              v-model="filters.q"
              type="text"
              placeholder="Search name, type, place, vet, status, date..."
              @input="debouncedLoad"
            />
          </div>

          <div ref="filterWrap" class="ev-filter-wrap">
            <button
              type="button"
              class="ev-btn ev-btn-outline ev-filter-btn"
              :class="{ 'is-filtered': hasActiveFilter }"
              @click="filterOpen = !filterOpen"
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 7h16M7 12h10M10 17h4" />
              </svg>
              Filter
              <span v-if="hasActiveFilter" class="ev-filter-dot" />
            </button>

            <div v-if="filterOpen" class="ev-popover">
              <div class="ev-pop-title">Show only...</div>

              <label class="ev-pop-field">
                <span>STATUS</span>
                <select v-model="filters.status" @change="applyFilters">
                  <option value="all">All</option>
                  <option value="Published">Published</option>
                  <option value="Pending">Pending</option>
                  <option value="Completed">Completed</option>
                  <option value="Cancelled">Cancelled</option>
                </select>
              </label>

              <label class="ev-pop-field">
                <span>EVENT TYPE</span>
                <select v-model="filters.program" @change="applyFilters">
                  <option value="all">All</option>
                  <option value="v">Vaccination</option>
                  <option value="deworming">Deworming</option>
                  <option value="c">Castration</option>
                  <option value="l">Livestock</option>
                </select>
              </label>

              <label class="ev-pop-field">
                <span>SLOTS</span>
                <select v-model="filters.slots_filter" @change="applyFilters">
                  <option value="all">All</option>
                  <option value="open">Has open slots</option>
                  <option value="full">Full</option>
                  <option value="pending">With pending</option>
                </select>
              </label>

              <label class="ev-pop-field">
                <span>VETERINARIAN</span>
                <select v-model="filters.veterinarian" @change="applyFilters">
                  <option value="all">All</option>
                  <option v-for="v in veterinarianOptions" :key="v" :value="v">
                    {{ v }}
                  </option>
                </select>
              </label>

              <button type="button" class="ev-btn ev-btn-outline ev-clear-btn" @click="clearFilters">
                Clear filters
              </button>
            </div>
          </div>

          <div class="ev-dates">
            <label for="ev-date-from">From</label>
            <input id="ev-date-from" v-model="filters.from" type="date" @change="applyFilters" />
            <label for="ev-date-to">to</label>
            <input id="ev-date-to" v-model="filters.to" type="date" @change="applyFilters" />
          </div>
        </div>
      </section>

      <section class="ev-table-card">
        <div class="ev-table-scroll">
          <table class="ev-table">
            <thead>
              <tr>
                <th>EVENT NAME</th>
                <th>EVENT TYPE</th>
                <th>SCHEDULE</th>
                <th>LOCATION</th>
                <th>REGISTERED</th>
                <th>VETERINARIAN</th>
                <th>MEDICINE LOT NO.</th>
                <th>STATUS</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading && !rows.length">
                <td colspan="8" class="ev-empty-cell">Loading events...</td>
              </tr>
              <tr v-else-if="!rows.length">
                <td colspan="8" class="ev-empty-cell">No events match your filters.</td>
              </tr>
              <tr
                v-for="ev in pagedRows"
                :key="ev.id"
                class="ev-row"
                :class="{ 'is-live': ev.status === 'Ongoing' }"
                @click="openDetailView(ev)"
              >
                <td class="col-name">{{ ev.title }}</td>
                <td>
                  <span class="ev-type-pill">{{ eventTypeLabel(ev) }}</span>
                </td>
                <td>
                  <div class="ev-sched-date">{{ formatShortDate(ev.event_date) }}</div>
                  <div class="ev-sched-time">{{ ev.time_window || '—' }}</div>
                </td>
                <td>{{ ev.location || ev.barangay || '—' }}</td>
                <td>
                  <template v-if="ev.status === 'Upcoming' && !activeRegCount(ev)">
                    <span class="ev-dash">—</span>
                  </template>
                  <template v-else>
                    <div class="ev-reg-ratio">{{ activeRegCount(ev) }} / {{ ev.slots || 0 }}</div>
                    <div v-if="(ev.pending_registrations_count || 0) > 0" class="ev-pending-pill">
                      {{ ev.pending_registrations_count }} pending
                    </div>
                  </template>
                </td>
                <td>{{ ev.veterinarian || '—' }}</td>
                <td>
                  <template v-if="ev.medicine_lot_no">
                    <div class="ev-lot-code">{{ ev.medicine_lot_no }}</div>
                    <div class="ev-lot-cat">({{ medicineCategoryLabel(ev) }})</div>
                  </template>
                  <span v-else class="ev-dash">—</span>
                </td>
                <td>
                  <span class="ev-status-pill" :class="eventStatusClass(ev.status)">
                    {{ eventStatusLabel(ev.status) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="ev-pager">
          <span>Records per page:</span>
          <select v-model.number="perPage" aria-label="Records per page" @change="page = 1">
            <option v-for="n in perPageOptions" :key="n" :value="n">{{ n === 0 ? 'All' : n }}</option>
          </select>
          <span class="ev-pager-range">{{ rangeText }}</span>
          <button type="button" class="ev-pager-btn" :disabled="page <= 1" aria-label="Previous page" @click="page--">‹</button>
          <button type="button" class="ev-pager-btn" :disabled="page >= totalPages" aria-label="Next page" @click="page++">›</button>
        </div>
      </section>


    </template>

    <!-- ── NEW / EDIT EVENT MODAL ────────────────────────────────────────── -->
    <q-dialog v-model="eventFormOpen" persistent>
      <div class="ev-modal">
        <div class="ev-modal-head">
          <div>
            <h3>{{ editingEventId ? 'Edit Event' : 'New Event' }}</h3>
            <p>
              {{ editingEventId ? 'Update event schedule and details before publishing.' : 'New events start as Pending (hidden from clients) until you press Start.' }}
            </p>
          </div>
          <button type="button" class="ev-modal-close" @click="eventFormOpen = false">✕</button>
        </div>

        <form class="ev-modal-form" @submit.prevent="submitEventForm">
          <div class="ev-form-grid">
            <label class="ev-field ev-span-2">
              <span>EVENT NAME *</span>
              <input v-model.trim="eventForm.title" type="text" required placeholder="e.g., Free Deworming" />
            </label>

            <label class="ev-field">
              <span>EVENT TYPE *</span>
              <select v-model="eventForm.typeKey" required>
                <option value="Vaccination">Vaccination</option>
                <option value="Deworming">Deworming</option>
                <option value="Castration">Castration</option>
                <option value="Livestock">Livestock</option>
              </select>
            </label>

            <label class="ev-field">
              <span>DATE *</span>
              <input v-model="eventForm.event_date" type="date" required />
            </label>

            <label class="ev-field">
              <span>TIME SCHEDULE *</span>
              <input v-model.trim="eventForm.time_window" type="text" required placeholder="8am - 3pm" />
            </label>

            <label class="ev-field">
              <span>TOTAL SLOTS *</span>
              <input v-model.number="eventForm.slots" type="number" min="1" max="5000" required />
            </label>

            <label class="ev-field">
              <span>LOCATION *</span>
              <input v-model.trim="eventForm.location" type="text" required placeholder="e.g., Apokon Barangay Hall" />
            </label>

            <label class="ev-field">
              <span>BARANGAY</span>
              <select v-model="eventForm.barangay">
                <option value="">Select barangay...</option>
                <option v-for="b in BARANGAY_NAMES" :key="b" :value="b">{{ b }}</option>
              </select>
            </label>

            <label class="ev-field">
              <span>VETERINARIAN *</span>
              <input v-model.trim="eventForm.veterinarian" type="text" required placeholder="e.g., Dr. Ana Reyes" />
            </label>

            <div class="ev-field ev-combo">
  <span>MEDICINE LOT NO. *</span>
  <input
    v-model="lotSearch"
    type="text"
    placeholder="Search lot no. or medicine..."
    autocomplete="off"
    @focus="lotOpen = true"
    @input="onLotTyping"
    @blur="lotOpen = false"
    @keydown.esc="lotOpen = false"
  />
  <ul v-if="lotOpen" class="ev-combo-list">
    <li
      v-for="l in filteredLots"
      :key="`${l.id}-${l.lot_no}`"
      @mousedown.prevent="pickLot(l)"
    >
      <strong>{{ l.lot_no }}</strong>
      <small>{{ l.name }}<template v-if="l.category"> · {{ l.category }}</template></small>
    </li>
    <li v-if="!filteredLots.length" class="ev-combo-empty">
      {{ lotsLoading ? 'Loading lots...' : 'No matching lot found' }}
    </li>
  </ul>
</div>

            <label class="ev-field">
              <span>MEDICINE TYPE *</span>
              <input v-model.trim="eventForm.medicine_type" type="text" required placeholder="e.g., Deworming, Vaccine, Anesthesia" />
            </label>

            <label class="ev-field">
              <span>REASON / CATEGORY</span>
              <input v-model.trim="eventForm.reason" type="text" placeholder="e.g., Anti-rabies drive" />
            </label>

            <label class="ev-field ev-span-2">
              <span>NOTES / DETAILS</span>
              <textarea v-model.trim="eventForm.notes" rows="2" placeholder="Optional event notes for staff..." />
            </label>
          </div>

          <div class="ev-modal-footer">
            <button type="button" class="ev-btn ev-btn-outline" @click="eventFormOpen = false">
              Cancel
            </button>
            <button type="submit" class="ev-btn ev-btn-primary" :disabled="actionBusy">
              {{ actionBusy ? 'Saving...' : (editingEventId ? 'Save Changes' : 'Create Event') }}
            </button>
          </div>
        </form>
      </div>
    </q-dialog>

    <!-- ── END EVENT CONFIRMATION MODAL (Screenshot 6) ───────────────────── -->
    <q-dialog v-model="endModalOpen" persistent>
      <div class="ev-end-modal">
        <div class="ev-end-icon">
          <span class="ev-end-square" />
        </div>
        <h3>End this event?</h3>
        <p class="ev-end-warn">Do this only after the event is over. You cannot undo it.</p>
        <div class="ev-end-counts">
          <p>
            <strong>{{ detailCounts.approved }}</strong> approved but not marked completed → <strong>Cancelled</strong> (did not show up).
          </p>
          <p>
            <strong>{{ detailCounts.pending }}</strong> still pending → <strong>Rejected</strong>.
          </p>
        </div>
        <div class="ev-end-footer">
          <button type="button" class="ev-btn ev-btn-outline" :disabled="actionBusy" @click="endModalOpen = false">
            No, go back
          </button>
          <button type="button" class="ev-btn ev-btn-danger" :disabled="actionBusy" @click="confirmEndEvent">
            {{ actionBusy ? 'Ending...' : 'Yes, end it' }}
          </button>
        </div>
      </div>
    </q-dialog>

    <!-- ── DELETE PENDING EVENT MODAL ────────────────────────────────────── -->
    <q-dialog v-model="confirmDeleteOpen" persistent>
      <div class="ev-end-modal">
        <div class="ev-end-icon">
          <span class="ev-end-square" />
        </div>
        <h3>Delete this event?</h3>
        <p class="ev-end-warn">This removes the event and any draft registrations permanently.</p>
        <div class="ev-end-footer">
          <button type="button" class="ev-btn ev-btn-outline" :disabled="actionBusy" @click="confirmDeleteOpen = false">
            Cancel
          </button>
          <button type="button" class="ev-btn ev-btn-danger" :disabled="actionBusy" @click="confirmDeleteEvent">
            {{ actionBusy ? 'Deleting...' : 'Yes, delete' }}
          </button>
        </div>
      </div>
    </q-dialog>

    <!-- ── REJECT REGISTRATION REASON MODAL ─────────────────────────────── -->
    <q-dialog v-model="rejectReasonModalOpen" persistent>
      <div v-if="reviewTarget" class="ev-modal">
        <div class="ev-modal-head">
          <div>
            <h3>Reject Registration</h3>
            <p>
              {{ reviewTarget.client?.name || 'Client' }} · {{ reviewTarget.client?.client_code || '—' }}
            </p>
          </div>
          <button type="button" class="ev-modal-close" @click="rejectReasonModalOpen = false">✕</button>
        </div>

        <div class="rev-reject-box" style="margin-top: 0;">
          <span class="ed-label">SELECT REASON</span>
          <div class="rev-chips">
            <button
              v-for="r in rejectReasonOptions"
              :key="r"
              type="button"
              class="rev-chip"
              :class="{ active: reviewRejectChip === r }"
              @click="reviewRejectChip = r"
            >
              {{ r }}
            </button>
          </div>
          <input
            v-if="reviewRejectChip === 'Other'"
            v-model.trim="reviewRejectCustom"
            type="text"
            class="rev-custom-input"
            placeholder="Enter reason for rejection..."
          />
        </div>

        <div class="ev-modal-footer">
          <button type="button" class="ev-btn ev-btn-outline" :disabled="actionBusy" @click="rejectReasonModalOpen = false">
            Cancel
          </button>
          <button type="button" class="ev-btn ev-btn-danger" :disabled="actionBusy" @click="saveRegDecision('Rejected')">
            {{ actionBusy ? 'Rejecting...' : 'Confirm Reject' }}
          </button>
        </div>
      </div>
    </q-dialog>

    <!-- ── ANIMAL SERVICE RECORDS MODAL ──────────────────────────────────── -->
    <q-dialog v-model="animalRecordsOpen">
  <div v-if="selectedAnimal" class="am-modal">
    <div class="am-head">
      <div class="am-avatar">{{ initialLetter(selectedAnimal.name) }}</div>
      <div class="am-title">
        <h3>{{ selectedAnimal.name }}</h3>
        <p>{{ selectedAnimal.animal_code || selectedAnimal.id }} · {{ selectedAnimal.species }}{{ selectedAnimal.breed ? ` · ${selectedAnimal.breed}` : '' }}</p>
      </div>
      <span class="reg-status-pill" :class="regStatusClass(animalStatus(selectedAnimal))">{{ animalStatusLabel(selectedAnimal) }}</span>
      <button type="button" class="am-close" aria-label="Close" @click="animalRecordsOpen = false">×</button>
    </div>

    <div class="am-info">
      <div class="am-grid">
        <div><span class="ed-label">SPECIES</span><strong>{{ selectedAnimal.species || '—' }}</strong></div>
        <div><span class="ed-label">BREED</span><strong>{{ selectedAnimal.breed || '—' }}</strong></div>
        <div><span class="ed-label">SEX</span><strong>{{ selectedAnimal.sex || '—' }}</strong></div>
        <div><span class="ed-label">AGE</span><strong>{{ selectedAnimal.age_label || '—' }}</strong></div>
        <div><span class="ed-label">OWNER</span><strong>{{ reviewTarget?.client?.name || '—' }}</strong></div>
        <div><span class="ed-label">STATUS</span><strong>{{ selectedAnimal.healthStatus || 'Alive' }}</strong></div>
      </div>
      <div class="am-idcard">
  <img
    v-if="animalQr"
    :src="animalQr"
    :alt="`QR code for ${selectedAnimal.animal_code || selectedAnimal.id}`"
    width="110"
    height="110"
    class="am-qr"
  >
  <div>
    <span class="ed-label">UNIQUE ANIMAL ID</span>
    <strong>{{ selectedAnimal.animal_code || selectedAnimal.id }}</strong>
  </div>
</div>
    </div>

    <section v-for="grp in recordGroups" :key="grp.title" class="am-records">
      <h4>{{ grp.title }}</h4>
      <table class="am-table">
        <thead>
          <tr><th>TREATMENT</th><th>DATE GIVEN</th><th>NEXT DUE</th><th>BATCH NO.</th><th>STATUS</th></tr>
        </thead>
        <tbody>
          <tr v-if="!grp.rows.length"><td colspan="5" class="am-empty">No records yet</td></tr>
          <tr v-for="(r, i) in grp.rows" :key="r.id || i">
            <td>{{ r.treatment }}</td>
            <td>{{ formatShortDate(r.given) }}</td>
            <td>{{ r.next_due ? formatShortDate(r.next_due) : '—' }}</td>
            <td>{{ r.batch || '—' }}</td>
            <td>{{ r.status || '—' }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <div v-if="reviewEventIsLive && animalStatus(selectedAnimal) === 'Pending'" class="am-footer">
  <button type="button" class="ev-btn ev-btn-danger" :disabled="actionBusy" @click="openAnimalReject">✕ Reject</button>
  <button type="button" class="ev-btn ev-btn-primary" :disabled="actionBusy" @click="askAnimal('Approved')">✓ Approve</button>
</div>
<div v-else-if="reviewEventIsLive && animalStatus(selectedAnimal) === 'Approved'" class="am-footer">
  <button type="button" class="ev-btn ev-btn-primary" :disabled="actionBusy" @click="askAnimal('Completed')">✓ Mark as completed</button>
</div>
  </div>
</q-dialog>

<q-dialog v-model="confirmOpen" persistent>
  <div class="ev-confirm-modal">
    <h3>{{ confirmTitle }}</h3>
    <p>{{ confirmSubtitle }}</p>
    <div class="ev-confirm-footer">
      <button type="button" class="ev-btn ev-btn-outline" :disabled="actionBusy" @click="confirmOpen = false">Cancel</button>
      <button type="button" class="ev-btn ev-btn-primary" :disabled="actionBusy" @click="runConfirm">Confirm</button>
    </div>
  </div>
</q-dialog>

<!-- Success -->
<q-dialog v-model="doneModal.open">
  <div class="ev-end-modal">
    <div class="ev-end-icon is-success">✓</div>
    <h3 class="is-success">{{ doneModal.title }}</h3>
    <p class="ev-end-warn">{{ doneModal.message }}</p>
    <button type="button" class="ev-btn ev-btn-primary ev-done-btn" @click="doneModal.open = false">OK</button>
  </div>
</q-dialog>

    <!-- ── QR CAMERA SCANNER MODAL ───────────────────────────────────────── -->
    <q-dialog v-model="qrModalOpen" persistent>
      <div class="ev-modal qr-modal">
        <div class="ev-modal-head">
          <div>
            <h3>Scan Client QR Code</h3>
            <p>Point your camera at the client registration QR code.</p>
          </div>
          <button type="button" class="ev-modal-close" @click="closeQrScanner">✕</button>
        </div>

        <div class="qr-stage">
          <video ref="qrVideoEl" class="qr-video" autoplay playsinline muted />
        </div>
        <div v-if="qrError" class="verify-alert is-error">{{ qrError }}</div>
        <div class="ev-modal-footer">
          <button type="button" class="ev-btn ev-btn-outline" @click="closeQrScanner">
            Close Camera
          </button>
        </div>
      </div>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import QRCode from 'qrcode'
import { useQuasar } from 'quasar'
import { eventsApi, stocksApi } from '@/services/vrmsService'
import { BARANGAY_NAMES } from '@/assets/tagumBarangays'

const $q = useQuasar()
const animalQr = ref('')

// The QR holds the animal's tag code, which "Check Client ID" can look up

const loading = ref(false)
const actionBusy = ref(false)
const rows = ref([])
const limit = ref(500)
const meta = reactive({
  total: 0,
  total_all: 0,
  showing: 0,
  has_more: false,
  veterinarians: [],
})
const perPage = ref(10) // 0 = All
const page = ref(1)
const perPageOptions = [5, 7, 10, 15, 20, 25, 50, 0]
const regPerPage = ref(10) // 0 = All
const regPage = ref(1)

const rejectScope = ref('registration') // 'registration' | 'animal'
const doneModal = reactive({ open: false, title: '', message: '' })

const reviewEvent = computed(() => reviewTarget.value?.event || detailEvent.value)

function animalStatus(a) {
  return a?.event_status || reviewTarget.value?.status || 'Pending'
}

function animalStatusLabel(a) {
  const s = animalStatus(a)
  return s === 'Pending' ? 'Pending approval' : s
}



const animalRecordRows = computed(() => (selectedAnimal.value?.service_records || []).map((r) => ({
  id: r.id,
  treatment: r.treatment || r.service || r.program || 'Veterinary service',
  given: r.date_given || r.service_date || r.created_at,
  next_due: r.next_due || r.next_due_date,
  batch: r.batch_no || r.lot_no || r.medicine_lot_no,
  status: r.status,
})))

const recordGroups = computed(() => [
  { title: 'Vaccine records', rows: animalRecordRows.value.filter((r) => !/deworm/i.test(r.treatment)) },
  { title: 'Deworming records', rows: animalRecordRows.value.filter((r) => /deworm/i.test(r.treatment)) },
])

function currentRejectReason() {
  return reviewRejectChip.value === 'Other'
    ? (reviewRejectCustom.value || 'Other')
    : reviewRejectChip.value
}

const confirmOpen = ref(false)
const confirmKind = ref('registration') // 'registration' | 'animal'
const confirmStatus = ref('Approved')   // 'Approved' | 'Completed'

const confirmTitle = computed(() => {
  const what = confirmKind.value === 'animal' ? 'animal' : 'registration'
  return confirmStatus.value === 'Completed'
    ? `Mark this ${what} as completed?`
    : `Approve this ${what}?`
})

const confirmSubtitle = computed(() => (
  confirmKind.value === 'animal'
    ? `${selectedAnimal.value?.name || ''} · ${selectedAnimal.value?.animal_code || selectedAnimal.value?.id || ''}`
    : `${reviewTarget.value?.client?.name || 'Client'} · ${reviewEventTitle.value}`
))

function askRegistration(status) {
  confirmKind.value = 'registration'
  confirmStatus.value = status
  confirmOpen.value = true
}

function askAnimal(status) {
  confirmKind.value = 'animal'
  confirmStatus.value = status
  confirmOpen.value = true
}

async function runConfirm() {
  confirmOpen.value = false
  if (confirmKind.value === 'animal') await saveAnimalDecision(confirmStatus.value)
  else await saveRegDecision(confirmStatus.value)
}

function openAnimalReject() {
  rejectScope.value = 'animal'
  reviewRejectChip.value = 'Full capacity'
  reviewRejectCustom.value = ''
  rejectReasonModalOpen.value = true
}

function confirmReject() {
  return rejectScope.value === 'animal' ? saveAnimalDecision('Rejected') : saveRegDecision('Rejected')
}
async function saveAnimalDecision(status) {
  if (!reviewTarget.value || !selectedAnimal.value) return
  actionBusy.value = true
  try {
    const animalName = selectedAnimal.value.name
    const res = await eventsApi.updateRegistrationAnimal(
      reviewEventId.value,
      reviewTarget.value.id,
      selectedAnimal.value.id,
      { status, reason: status === 'Rejected' ? currentRejectReason() : null },
    )
    if (res?.data) {
      reviewTarget.value = { ...res.data, event: reviewTarget.value.event || detailEvent.value }
    }
    rejectReasonModalOpen.value = false
    animalRecordsOpen.value = false
    if (status === 'Approved' || status === 'Completed') {
      doneModal.title = status === 'Approved' ? 'Animal approved' : 'Animal completed'
      doneModal.message = status === 'Approved'
        ? `${animalName} is now approved. After the visit, tap "Mark as completed".`
        : `${animalName} has been marked as completed.`
      doneModal.open = true
    }
    if (detailViewOpen.value) await loadRegistrations()
  } catch (err) {
    $q.notify({ type: 'negative', message: err.response?.data?.message || 'Could not update animal.' })
  } finally {
    actionBusy.value = false
  }
}

const regPagedRows = computed(() => {
  if (!regPerPage.value) return regRows.value
  const start = (regPage.value - 1) * regPerPage.value
  return regRows.value.slice(start, start + regPerPage.value)
})

const regTotalPages = computed(() => (
  regPerPage.value ? Math.max(1, Math.ceil(regRows.value.length / regPerPage.value)) : 1
))

const regStartIndex = computed(() => (
  regPerPage.value ? (regPage.value - 1) * regPerPage.value : 0
))

const regRangeText = computed(() => {
  const total = regRows.value.length
  if (!total) return '0 of 0'
  const start = regStartIndex.value + 1
  const end = regPerPage.value ? Math.min(regPage.value * regPerPage.value, total) : total
  return `${start}–${end} of ${total}`
})

const pagedRows = computed(() => {
  if (!perPage.value) return rows.value
  const start = (page.value - 1) * perPage.value
  return rows.value.slice(start, start + perPage.value)
})

const totalPages = computed(() => (
  perPage.value ? Math.max(1, Math.ceil(rows.value.length / perPage.value)) : 1
))

const rangeText = computed(() => {
  const total = rows.value.length
  if (!total) return '0 of 0'
  const start = perPage.value ? (page.value - 1) * perPage.value + 1 : 1
  const end = perPage.value ? Math.min(page.value * perPage.value, total) : total
  return `${start}–${end} of ${total}`
})
const lots = ref([])
const lotsLoading = ref(false)
const lotSearch = ref('')
const lotOpen = ref(false)

const filteredLots = computed(() => {
  const q = lotSearch.value.trim().toLowerCase()
  if (!q) return lots.value
  return lots.value.filter((l) => `${l.lot_no} ${l.name} ${l.category || ''}`.toLowerCase().includes(q))
})

function normalizeLots(res) {
  const list = Array.isArray(res) ? res : (res?.data || res?.items || [])
  const out = []
  list.forEach((item) => {
    const batches = item.batches || item.stock_batches
    if (Array.isArray(batches)) {
      batches.forEach((b) => out.push({
        id: b.id,
        lot_no: b.lot_no || b.lot_number || b.batch_no,
        name: item.name,
        category: item.category || item.type,
      }))
    } else if (item.lot_no || item.lot_number) {
      out.push({
        id: item.id,
        lot_no: item.lot_no || item.lot_number,
        name: item.name,
        category: item.category || item.type,
      })
    }
  })
  return out.filter((l) => l.lot_no)
}

async function loadLots() {
  lotsLoading.value = true
  try {
    lots.value = normalizeLots(await stocksApi.list({ limit: 500 }))
  } catch {
    lots.value = []
  } finally {
    lotsLoading.value = false
  }
}

function onLotTyping() {
  lotOpen.value = true
  eventForm.medicine_lot_no = '' // must pick from the list
}

function pickLot(l) {
  eventForm.medicine_lot_no = l.lot_no
  lotSearch.value = l.lot_no
  if (l.category) eventForm.medicine_type = l.category
  lotOpen.value = false
}

const filters = reactive({
  q: '',
  status: 'all',
  program: 'all',
  slots_filter: 'all',
  veterinarian: 'all',
  from: '',
  to: '',
})

const filterOpen = ref(false)
const filterWrap = ref(null)

// Verify Client ID state
const verifyViewOpen = ref(false)
const verifyQuery = ref('')
const verifyLoading = ref(false)
const verifyError = ref('')
const verifyResult = ref(null)

const qrModalOpen = ref(false)
const qrVideoEl = ref(null)
const qrError = ref('')
let qrStream = null
let qrTimer = null

// Event Detail state
const detailViewOpen = ref(false)
const detailEvent = ref(null)
const regLoading = ref(false)
const regRows = ref([])
const detailCounts = reactive({
  taken: 0,
  pending: 0,
  approved: 0,
  completed: 0,
})
const detailAnimalOptions = ref([])
const regFilters = reactive({
  q: '',
  status: 'all',
  animal: 'all',
})

const endModalOpen = ref(false)
const confirmDeleteOpen = ref(false)

// Registration detail (Review) view & Reject reason modal
const reviewViewOpen = ref(false)
const rejectReasonModalOpen = ref(false)
const reviewTarget = ref(null)
const reviewEventId = ref(null)
const reviewRejectChip = ref('Full capacity')
const reviewRejectCustom = ref('')
const rejectReasonOptions = ['Full capacity', 'Incomplete info', 'Did not meet criteria', 'Duplicate', 'Other']
const animalRecordsOpen = ref(false)
const selectedAnimal = ref(null)

watch(() => selectedAnimal.value?.animal_code || selectedAnimal.value?.id, async (code) => {
  animalQr.value = ''
  if (code === undefined || code === null || code === '') return
  try {
    animalQr.value = await QRCode.toDataURL(String(code), { width: 240, margin: 1 })
  } catch {
    animalQr.value = ''
  }
})

// New / Edit Event modal
const eventFormOpen = ref(false)
const editingEventId = ref(null)
const eventForm = reactive({
  title: '',
  typeKey: 'Vaccination',
  event_date: new Date().toISOString().slice(0, 10),
  time_window: '8am - 3pm',
  location: '',
  barangay: '',
  veterinarian: '',
  medicine_lot_no: '',
  medicine_type: 'Vaccine',
  reason: '',
  slots: 80,
  notes: '',
})

let searchTimer = null
let regSearchTimer = null

const hasActiveFilter = computed(() => (
  filters.status !== 'all'
  || filters.program !== 'all'
  || filters.slots_filter !== 'all'
  || filters.veterinarian !== 'all'
))

const veterinarianOptions = computed(() => meta.veterinarians || [])


const verifyRegistrations = computed(() => verifyResult.value?.registrations || [])

const reviewPetAnimals = computed(() => (
  (reviewTarget.value?.animals || []).filter((a) => a.category !== 'livestock')
))

const reviewLivestockAnimals = computed(() => (
  (reviewTarget.value?.animals || []).filter((a) => a.category === 'livestock')
))

const reviewEventTitle = computed(() => (
  reviewTarget.value?.event?.title || detailEvent.value?.title || 'Event'
))

const reviewEventIsLive = computed(() => (
  (reviewTarget.value?.event?.status || detailEvent.value?.status) === 'Ongoing'
))

function initialLetter(name) {
  return String(name || '?').trim().charAt(0).toUpperCase() || '?'
}

function formatSex(sex) {
  if (sex === 'M') return 'Male'
  if (sex === 'F') return 'Female'
  return sex || '—'
}

function activeRegCount(ev) {
  if (!ev) return 0
  if (ev.active_registrations_count !== undefined && ev.active_registrations_count !== null) {
    return Number(ev.active_registrations_count)
  }
  return Number(ev.registrations_count || 0)
}

function eventTypeLabel(ev) {
  if (!ev) return 'Event'
  if (ev.program === 'v') return 'Vaccination'
  if (ev.program === 'c') return 'Castration'
  if (ev.program === 'l') {
    const text = `${ev.title || ''} ${ev.reason || ''} ${ev.medicine_lot_no || ''}`.toLowerCase()
    if (text.includes('deworm') || text.startsWith('dw-')) return 'Deworming'
    return 'Livestock'
  }
  return 'Event'
}

function medicineCategoryLabel(ev) {
  if (!ev) return 'Medicine'
  if (ev.medicine_type) return ev.medicine_type
  const lot = (ev.medicine_lot_no || '').toUpperCase()
  if (lot.startsWith('DW-')) return 'Deworming'
  if (lot.startsWith('VX-') || lot.startsWith('AR-')) return 'Vaccine'
  if (lot.startsWith('AN-')) return 'Anesthesia'
  if (ev.program === 'v') return 'Vaccine'
  if (ev.program === 'c') return 'Anesthesia'
  return eventTypeLabel(ev) === 'Deworming' ? 'Deworming' : 'Livestock'
}

function eventStatusLabel(status) {
  if (status === 'Ongoing') return 'Published'
  if (status === 'Upcoming') return 'Pending'
  if (status === 'Closed') return 'Completed'
  return status || 'Pending'
}

function eventStatusClass(status) {
  if (status === 'Ongoing') return 'is-published'
  if (status === 'Upcoming') return 'is-pending'
  if (status === 'Closed') return 'is-completed'
  return 'is-cancelled'
}

function regStatusClass(status) {
  if (status === 'Pending') return 'is-pending'
  if (status === 'Approved') return 'is-approved'
  if (status === 'Completed') return 'is-completed'
  if (status === 'Rejected' || status === 'Cancelled') return 'is-rejected'
  return ''
}

function formatShortDate(value) {
  if (!value) return '—'
  const d = new Date(String(value).includes('T') ? value : `${value}T00:00:00`)
  if (Number.isNaN(d.getTime())) return String(value).slice(0, 10)
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function formatClientAddress(client) {
  if (!client) return '—'
  if (client.address && client.barangay && !client.address.includes(client.barangay)) {
    return `${client.address}, ${client.barangay}, Tagum City`
  }
  return client.address || (client.barangay ? `${client.barangay}, Tagum City` : '—')
}

async function loadEvents() {
  loading.value = true
  try {
    const params = { limit: limit.value }
    if (filters.q) params.q = filters.q
    if (filters.status !== 'all') params.status = filters.status
    if (filters.program === 'deworming') {
      params.program = 'l'
      params.q = filters.q || 'Deworming'
    } else if (filters.program !== 'all') {
      params.program = filters.program
    }
    if (filters.slots_filter !== 'all') params.slots_filter = filters.slots_filter
    if (filters.veterinarian !== 'all') params.veterinarian = filters.veterinarian
    if (filters.from) params.from = filters.from
    if (filters.to) params.to = filters.to

    const res = await eventsApi.list(params)
    rows.value = res.data || []
    Object.assign(meta, res.meta || {
      total: rows.value.length,
      total_all: rows.value.length,
      showing: rows.value.length,
      has_more: false,
      veterinarians: [],
    })
    if (page.value > totalPages.value) page.value = totalPages.value
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to load events.',
    })
  } finally {
    loading.value = false
  }
}

function debouncedLoad() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    page.value = 1
    loadEvents()
  }, 240)
}

function applyFilters() {
  page.value = 1
  loadEvents()
}

function clearFilters() {
  filters.status = 'all'
  filters.program = 'all'
  filters.slots_filter = 'all'
  filters.veterinarian = 'all'
  filterOpen.value = false
  page.value = 1
  loadEvents()
}

// ── Detail View ─────────────────────────────────────────────────────────────
async function openDetailView(ev) {
  detailEvent.value = { ...ev }
  detailViewOpen.value = true
  regFilters.q = ''
  regFilters.status = 'all'
  regFilters.animal = 'all'
  await loadRegistrations()
  regPage.value = 1
}

function closeDetailView() {
  detailViewOpen.value = false
  detailEvent.value = null
  loadEvents()
}

async function loadRegistrations() {
  if (!detailEvent.value) return
  regLoading.value = true
  try {
    const params = {}
    if (regFilters.q) params.q = regFilters.q
    if (regFilters.status !== 'all') params.status = regFilters.status
    if (regFilters.animal !== 'all') params.animal = regFilters.animal

    const res = await eventsApi.registrations(detailEvent.value.id, params)
    if (res.event) detailEvent.value = res.event
    regRows.value = res.data || []
    if (regPage.value > regTotalPages.value) regPage.value = regTotalPages.value
    Object.assign(detailCounts, res.meta?.counts || { taken: 0, pending: 0, approved: 0, completed: 0 })
    detailAnimalOptions.value = res.meta?.animals || []
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to load event registrations.',
    })
  } finally {
    regLoading.value = false
  }
}

function debouncedLoadRegistrations() {
  clearTimeout(regSearchTimer)
  regSearchTimer = setTimeout(() => {
    regPage.value = 1
    loadRegistrations()
  }, 220)
}

function notifyLocked() {
  $q.notify({
    type: 'warning',
    message: 'This event is live. Edit and Delete are locked because clients can already see it.',
  })
}

async function startEvent() {
  if (!detailEvent.value) return
  actionBusy.value = true
  try {
    const res = await eventsApi.startEvent(detailEvent.value.id)
    detailEvent.value = res.data
    $q.notify({ type: 'positive', message: 'Event is now Published (live) for clients.' })
    await Promise.all([loadRegistrations(), loadEvents()])
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Could not start event.',
    })
  } finally {
    actionBusy.value = false
  }
}

async function confirmEndEvent() {
  if (!detailEvent.value) return
  actionBusy.value = true
  try {
    const res = await eventsApi.endEvent(detailEvent.value.id)
    detailEvent.value = res.data
    endModalOpen.value = false
    $q.notify({
      type: 'positive',
      message: `Event ended (${res.cancelled_count || 0} cancelled, ${res.rejected_count || 0} rejected).`,
    })
    await Promise.all([loadRegistrations(), loadEvents()])
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Could not end event.',
    })
  } finally {
    actionBusy.value = false
  }
}

async function confirmDeleteEvent() {
  if (!detailEvent.value) return
  actionBusy.value = true
  try {
    await eventsApi.remove(detailEvent.value.id)
    confirmDeleteOpen.value = false
    detailViewOpen.value = false
    detailEvent.value = null
    $q.notify({ type: 'positive', message: 'Event deleted.' })
    await loadEvents()
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Could not delete event.',
    })
  } finally {
    actionBusy.value = false
  }
}

// ── New / Edit Event Modal ──────────────────────────────────────────────────
function defaultMedicineTypeForKey(typeKey) {
  if (typeKey === 'Vaccination') return 'Vaccine'
  if (typeKey === 'Castration') return 'Anesthesia'
  if (typeKey === 'Deworming') return 'Deworming'
  return 'Vitamins'
}

function openCreateEventModal() {
  lotSearch.value = ''
lotOpen.value = false
  editingEventId.value = null
  Object.assign(eventForm, {
    title: '',
    typeKey: 'Vaccination',
    event_date: new Date().toISOString().slice(0, 10),
    time_window: '8am - 3pm',
    location: '',
    barangay: '',
    veterinarian: '',
    medicine_lot_no: '',
    medicine_type: 'Vaccine',
    reason: '',
    slots: 80,
    notes: '',
  })
  eventFormOpen.value = true
}

function openEditEventModal(ev) {
  lotSearch.value = ev.medicine_lot_no || ''
lotOpen.value = false
  editingEventId.value = ev.id
  Object.assign(eventForm, {
    title: ev.title || '',
    typeKey: eventTypeLabel(ev),
    event_date: ev.event_date ? String(ev.event_date).slice(0, 10) : '',
    time_window: ev.time_window || '',
    location: ev.location || '',
    barangay: ev.barangay || '',
    veterinarian: ev.veterinarian || '',
    medicine_lot_no: ev.medicine_lot_no || '',
    medicine_type: ev.medicine_type || medicineCategoryLabel(ev),
    reason: ev.reason || '',
    slots: ev.slots || 80,
    notes: ev.notes || '',
  })
  eventFormOpen.value = true
}

function typeKeyToProgram(typeKey) {
  if (typeKey === 'Vaccination') return 'v'
  if (typeKey === 'Castration') return 'c'
  return 'l'
}

async function submitEventForm() {
  if (!eventForm.medicine_lot_no) {
  $q.notify({ type: 'warning', message: 'Please pick a medicine lot from the list.' })
  return
}
  actionBusy.value = true
  try {
    const payload = {
      program: typeKeyToProgram(eventForm.typeKey),
      title: eventForm.title,
      event_date: eventForm.event_date,
      time_window: eventForm.time_window || '8am - 3pm',
      location: eventForm.location,
      barangay: eventForm.barangay || null,
      veterinarian: eventForm.veterinarian,
      medicine_lot_no: eventForm.medicine_lot_no,
      medicine_type: eventForm.medicine_type || defaultMedicineTypeForKey(eventForm.typeKey),
      slots: Number(eventForm.slots) || 80,
      reason: eventForm.reason || (eventForm.typeKey === 'Deworming' ? 'Deworming' : null),
      notes: eventForm.notes || null,
    }

    if (editingEventId.value) {
      const res = await eventsApi.update(editingEventId.value, payload)
      if (detailEvent.value?.id === editingEventId.value) {
        detailEvent.value = res.data
      }
      $q.notify({ type: 'positive', message: 'Event updated.' })
    } else {
      await eventsApi.create(payload)
      $q.notify({ type: 'positive', message: 'Event created (status: Pending).' })
    }
    eventFormOpen.value = false
    await loadEvents()
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to save event.',
    })
  } finally {
    actionBusy.value = false
  }
}

// ── Registration Detail (Review) ────────────────────────────────────────────
function openReviewModal(reg, mode = 'view', eventId = null) {
  reviewTarget.value = { ...reg }
  reviewEventId.value = eventId || reg.event_id || detailEvent.value?.id
  reviewRejectChip.value = 'Full capacity'
  reviewRejectCustom.value = ''

  if (mode === 'reject') {
    rejectScope.value = 'registration'
    rejectReasonModalOpen.value = true
    return
  }

  reviewViewOpen.value = true
  verifyViewOpen.value = false
}

function closeReviewView() {
  reviewViewOpen.value = false
  reviewTarget.value = null
}

function openRejectReasonModal() {
  rejectScope.value = 'registration'
  reviewRejectChip.value = 'Full capacity'
  reviewRejectCustom.value = ''
  rejectReasonModalOpen.value = true
}

function openAnimalRecords(animal) {
  selectedAnimal.value = animal
  animalRecordsOpen.value = true
}

async function saveRegDecision(nextStatus) {
  if (!reviewTarget.value || !reviewEventId.value) return
  const rejectionReason = nextStatus === 'Rejected'
    ? (reviewRejectChip.value === 'Other' ? (reviewRejectCustom.value || 'Other') : reviewRejectChip.value)
    : null

  actionBusy.value = true
  try {
    const res = await eventsApi.updateRegistration(reviewEventId.value, reviewTarget.value.id, {
      status: nextStatus,
      rejection_reason: rejectionReason,
    })
    rejectReasonModalOpen.value = false
    if (res?.data) {
      reviewTarget.value = {
        ...res.data,
        event: reviewTarget.value.event || detailEvent.value,
      }
    }
    $q.notify({ type: 'positive', message: `Registration marked ${nextStatus}.` })
if (nextStatus === 'Approved' || nextStatus === 'Completed') {
  const name = reviewTarget.value?.client?.name || 'The client'
  doneModal.title = nextStatus === 'Approved' ? 'Registration approved' : 'Registration completed'
  doneModal.message = nextStatus === 'Approved'
    ? `${name}'s registration is now approved. After the visit, tap "Mark Completed".`
    : `${name}'s registration has been marked as completed.`
  doneModal.open = true
}
    if (detailViewOpen.value) {
      await loadRegistrations()
    }
    if (verifyViewOpen.value && verifyQuery.value) {
      await runVerifyClient()
    }
    await loadEvents()
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Could not update registration.',
    })
  } finally {
    actionBusy.value = false
  }
}

// ── Verify Client ID & QR Scanner ───────────────────────────────────────────
function openVerifyView() {
  verifyViewOpen.value = true
  detailViewOpen.value = false
  reviewViewOpen.value = false
  verifyQuery.value = ''
  verifyError.value = ''
  verifyResult.value = null
}

function closeVerifyView() {
  verifyViewOpen.value = false
  closeQrScanner()
}

async function runVerifyClient() {
  if (!verifyQuery.value) {
    verifyError.value = 'Please enter a Client ID or Pet ID first.'
    return
  }
  verifyLoading.value = true
  verifyError.value = ''
  try {
    verifyResult.value = await eventsApi.verifyClient(verifyQuery.value)
  } catch (err) {
    verifyError.value = err.response?.data?.message || 'Unable to verify client ID.'
  } finally {
    verifyLoading.value = false
  }
}

async function updateVerifyRegStatus(reg, status) {
  actionBusy.value = true
  try {
    await eventsApi.updateRegistration(reg.event_id, reg.id, { status })
    $q.notify({ type: 'positive', message: `Registration marked ${status}.` })
    await runVerifyClient()
    await loadEvents()
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to update registration.',
    })
  } finally {
    actionBusy.value = false
  }
}

function openEventFromVerify(ev) {
  verifyViewOpen.value = false
  openDetailView(ev)
}

async function openQrScanner() {
  qrError.value = ''
  qrModalOpen.value = true
  try {
    if (!navigator.mediaDevices?.getUserMedia) {
      qrError.value = 'Camera access is not supported in this browser.'
      return
    }
    qrStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' },
      audio: false,
    })
    setTimeout(() => {
      if (qrVideoEl.value) {
        qrVideoEl.value.srcObject = qrStream
      }
      startQrDetection()
    }, 80)
  } catch {
    qrError.value = 'Unable to open camera. Check browser permissions or type the Client ID manually.'
  }
}

function startQrDetection() {
  if (!('BarcodeDetector' in window)) {
    qrError.value = 'Automatic QR decoding is unavailable in this browser. Please enter the Client ID directly.'
    return
  }
  const detector = new window.BarcodeDetector({ formats: ['qr_code'] })
  clearInterval(qrTimer)
  qrTimer = setInterval(async () => {
    if (!qrVideoEl.value || qrVideoEl.value.readyState < 2) return
    try {
      const codes = await detector.detect(qrVideoEl.value)
      if (codes.length && codes[0].rawValue) {
        verifyQuery.value = String(codes[0].rawValue).trim()
        closeQrScanner()
        await runVerifyClient()
      }
    } catch {
      // ignore transient decode frames
    }
  }, 350)
}

function closeQrScanner() {
  qrModalOpen.value = false
  clearInterval(qrTimer)
  qrTimer = null
  if (qrStream) {
    qrStream.getTracks().forEach((t) => t.stop())
    qrStream = null
  }
}

function handleDocumentClick(e) {
  if (!filterOpen.value) return
  if (filterWrap.value && !filterWrap.value.contains(e.target)) {
    filterOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  loadEvents()
  loadLots()
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick)
  closeQrScanner()
  clearTimeout(searchTimer)
  clearTimeout(regSearchTimer)
})
</script>

<style scoped>
.ev-confirm-modal {
  --ev-green: #0f6534;
  --ev-ink: #17271e;
  --ev-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, sans-serif;
  width: 440px;
  max-width: 92vw;
  background: #fff;
  border-radius: 18px;
  padding: 26px 26px 22px;
  box-shadow: 0 24px 56px rgba(10, 32, 18, 0.25);
}
.ev-confirm-modal h3 { margin: 0; font-size: 22px; font-weight: 800; color: var(--ev-green); }
.ev-confirm-modal p { margin: 10px 0 22px; font-size: 14px; color: var(--ev-mut); }
.ev-confirm-footer { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }

.ev-end-icon.is-success { background: #dcfce7; color: #166534; font-size: 22px; font-weight: 800; }
.ev-end-modal h3.is-success { color: var(--ev-green); }
.ev-done-btn { width: 100%; height: 44px; }

.am-modal {
  --ev-green: #0f6534;
  --ev-line: #d4e0d8;
  --ev-ink: #17271e;
  --ev-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
  width: 920px;
  max-width: 94vw;
  max-height: 90vh;
  overflow-y: auto;
  background: #fff;
  border-radius: 20px;
  padding: 24px 28px;
  box-shadow: 0 24px 56px rgba(10, 32, 18, 0.25);
}
.am-head { display: flex; align-items: center; gap: 16px; margin-bottom: 18px; }
.am-avatar {
  width: 56px; height: 56px; border-radius: 14px; flex: none;
  background: #dfeee4; color: var(--ev-green);
  display: grid; place-items: center; font-size: 26px; font-weight: 800;
}
.am-title { flex: 1; min-width: 0; }
.am-title h3 { margin: 0; font-size: 24px; font-weight: 800; }
.am-title p { margin: 2px 0 0; font-size: 14px; color: var(--ev-mut); }
.am-close { border: 0; background: transparent; font-size: 28px; line-height: 1; cursor: pointer; color: var(--ev-ink); }

.am-info { display: grid; grid-template-columns: 1fr auto; gap: 20px; margin-bottom: 18px; }
.am-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px 20px; }
.am-grid strong { display: block; font-size: 16px; font-weight: 800; margin-top: 2px; }
.am-idcard {
  display: flex;
  align-items: center;
  gap: 16px;
  background: #f3f8f5;
  border: 1px solid #d9e5dd;
  border-radius: 16px;
  padding: 16px 20px;
}
.am-idcard strong { display: block; margin-top: 6px; font-size: 22px; font-weight: 800; color: var(--ev-green); }
.am-qr { border-radius: 8px; background: #fff; }
.am-records h4 { margin: 14px 0 6px; font-size: 20px; font-weight: 800; color: var(--ev-green); }
.am-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.am-table th { text-align: left; padding: 10px 14px; font-size: 12px; font-weight: 600; border-bottom: 1px solid #e4ebe6; }
.am-table td { padding: 10px 14px; }
.am-empty { color: var(--ev-mut); }

.am-footer {
  display: flex; justify-content: flex-end; gap: 12px;
  margin-top: 18px; padding-top: 16px; border-top: 1px solid #e4ebe6;
}

@media (max-width: 720px) {
  .am-info { grid-template-columns: 1fr; }
  .am-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

.ev-pager {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 14px;
  padding: 10px 18px;
  border-top: 1px solid #edf2ee;
  background: #fff;
  font-size: 12.5px;
  color: var(--ev-ink);
  flex: none;
}

.ev-pager select {
  border: 0;
  background: transparent;
  font: 600 13px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
  cursor: pointer;
  outline: none;
}

.ev-pager-btn {
  width: 28px;
  height: 28px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  font-size: 18px;
  line-height: 1;
  color: var(--ev-ink);
  cursor: pointer;
}

.ev-pager-btn:hover:not(:disabled) { background: #edf6f0; }
.ev-pager-btn:disabled { opacity: 0.35; cursor: default; }
.events-page {
  --ev-green: #0f6534;
  --ev-green-dark: #13512b;
  --ev-line: #d4e0d8;
  --ev-ink: #17271e;
  --ev-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, -apple-system, sans-serif;
  color: var(--ev-ink);
  padding: 20px 24px 14px;
  background: #f6f9f7;
}

.events-page.is-list-view {
  height: calc(var(--vrms-vh, 100vh) - 34px);
  min-height: 460px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.ev-accent-bar {
  width: 24px;
  height: 2px;
  background: #7c3aed;
  border-radius: 99px;
  margin-bottom: 4px;
}

.ev-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 14px;
  flex: none;
}

.ev-head h1 {
  margin: 0;
  font-size: 31px;
  line-height: 1.1;
  font-weight: 800;
  color: var(--ev-green);
  letter-spacing: -0.02em;
}

.ev-head p {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--ev-mut);
}

.ev-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.ev-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 40px;
  padding: 0 18px;
  border-radius: 11px;
  font: 700 13px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
  border: 1.5px solid transparent;
  transition: all 0.14s ease;
  white-space: nowrap;
}

.ev-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.ev-btn-sm {
  height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  font-size: 12.5px;
}

.ev-btn-xs {
  height: 30px;
  padding: 0 11px;
  border-radius: 8px;
  font-size: 12px;
}

.ev-btn-primary {
  background: var(--ev-green);
  color: #fff;
}

.ev-btn-primary:hover:not(:disabled) {
  background: var(--ev-green-dark);
}

.ev-btn-teal {
  background: #0d7a5f;
  color: #fff;
}

.ev-btn-outline {
  background: #fff;
  color: var(--ev-green);
  border-color: var(--ev-green);
}

.ev-btn-outline:hover:not(:disabled) {
  background: #edf6f0;
}

.ev-btn-danger {
  background: #b4231a;
  color: #fff;
}

.ev-btn-danger:hover:not(:disabled) {
  background: #991b1b;
}

.ev-btn-danger-outline {
  background: #fff;
  color: #b4231a;
  border-color: #d97a74;
}

.ev-btn-danger-outline:hover:not(:disabled) {
  background: #fef2f2;
}

.ev-id-badge {
  font-size: 14px;
}

/* Search & Filter Toolbar */
.ev-search-block {
  flex: none;
  margin-bottom: 12px;
}

.ev-search-title {
  font-size: 17px;
  font-weight: 800;
  color: var(--ev-green-dark);
  margin-bottom: 8px;
}

.ev-toolbar {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.ev-search-wrap {
  flex: 1 1 320px;
  min-width: 220px;
}

.ev-search-wrap input {
  width: 100%;
  height: 40px;
  padding: 0 14px;
  border-radius: 11px;
  border: 1px solid var(--ev-line);
  background: #fff;
  font: 500 13.5px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
  outline: none;
}

.ev-search-wrap input:focus {
  border-color: var(--ev-green);
}

.ev-filter-wrap {
  position: relative;
}

.ev-filter-btn svg {
  width: 15px;
  height: 15px;
  stroke: currentColor;
  stroke-width: 2;
  fill: none;
  stroke-linecap: round;
}

.ev-filter-btn.is-filtered {
  background: #edf6f0;
}

.ev-filter-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #d97706;
}

.ev-popover {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 244px;
  background: #fff;
  border: 1px solid #d4e0d8;
  border-radius: 16px;
  padding: 16px;
  box-shadow: 0 18px 40px rgba(15, 45, 25, 0.16);
  z-index: 40;
  display: grid;
  gap: 11px;
}

.ev-pop-title {
  font-size: 14px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.ev-pop-field {
  display: grid;
  gap: 4px;
}

.ev-pop-field span {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: var(--ev-mut);
}

.ev-pop-field select {
  height: 36px;
  border-radius: 9px;
  border: 1px solid var(--ev-line);
  padding: 0 10px;
  background: #fff;
  font: 600 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
}

.ev-clear-btn {
  width: 100%;
  height: 36px;
  margin-top: 2px;
}

.ev-dates {
  display: flex;
  align-items: center;
  gap: 8px;
}

.ev-dates label {
  font-size: 13px;
  font-weight: 700;
  color: var(--ev-green-dark);
}

.ev-dates input {
  height: 40px;
  padding: 0 11px;
  border-radius: 11px;
  border: 1px solid var(--ev-line);
  background: #fff;
  font: 500 13px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
}

/* Main Table Card */
.ev-table-card {
  flex: 1 1 0%;
  min-height: 170px;
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid var(--ev-line);
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 90, 44, 0.04);
}

.ed-table-card {
  flex: none;
  max-height: 480px;
}

.ev-table-scroll {
  flex: 1 1 0%;
  min-height: 0;
  overflow: auto;
  scrollbar-width: thin;
  scrollbar-color: #9bb1a3 #eef3ef;
}

.ev-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.ev-table thead th {
  position: sticky;
  top: 0;
  z-index: 2;
  background: #dfeee4;
  color: #175231;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  text-align: left;
  padding: 12px 16px;
  border-bottom: 1px solid #d1e2d7;
  white-space: nowrap;
}

.ev-table tbody td {
  padding: 13px 16px;
  border-bottom: 1px solid #edf2ee;
  vertical-align: middle;
  color: #1f2d25;
}

.ev-row {
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.ev-row:hover {
  background: #f5faf7;
}

.ev-row.is-live {
  background: #fffbeb;
  box-shadow: inset 4px 0 0 #d97706;
}

.ev-row.is-live:hover {
  background: #fef6d8;
}

.ev-row:last-child td {
  border-bottom: 0;
}

.ev-empty-cell {
  text-align: center;
  padding: 28px 16px !important;
  color: var(--ev-mut);
  font-weight: 600;
}

.col-name {
  font-weight: 800;
  color: var(--ev-green-dark);
}

.col-num {
  color: var(--ev-mut);
  font-weight: 700;
}

.col-mono {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.col-count {
  font-weight: 700;
}

.col-addr {
  max-width: 240px;
}

.ev-type-pill {
  display: inline-flex;
  align-items: center;
  padding: 4px 12px;
  border-radius: 999px;
  background: #e3f2e8;
  color: #166534;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.ev-sched-date {
  font-weight: 700;
  color: #14231a;
  line-height: 1.25;
}

.ev-sched-time {
  font-size: 12px;
  color: var(--ev-mut);
  margin-top: 2px;
}

.ev-reg-ratio {
  font-weight: 800;
  color: #14231a;
}

.ev-pending-pill {
  display: inline-block;
  margin-top: 4px;
  padding: 2px 9px;
  border-radius: 999px;
  background: #fde68a;
  color: #92400e;
  font-size: 11px;
  font-weight: 700;
  white-space: nowrap;
}

.ev-lot-code {
  font-weight: 700;
  color: #14231a;
}

.ev-lot-cat {
  font-size: 12px;
  font-weight: 700;
  color: #0d7a5f;
}

.ev-dash {
  color: var(--ev-mut);
  font-weight: 600;
}

.ev-status-pill,
.reg-status-pill {
  display: inline-flex;
  align-items: center;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.ev-status-pill.is-published,
.reg-status-pill.is-approved {
  background: #d1fae5;
  color: #065f46;
}

.ev-status-pill.is-pending,
.reg-status-pill.is-pending {
  background: #fef3c7;
  color: #92400e;
}

.ev-status-pill.is-completed,
.reg-status-pill.is-completed {
  background: #e5e7eb;
  color: #374151;
}

.ev-status-pill.is-cancelled,
.reg-status-pill.is-rejected {
  background: #fee2e2;
  color: #991b1b;
}

.ev-review-btn {
  height: 32px;
  padding: 0 14px;
  border-radius: 9px;
  border: 1.5px solid var(--ev-green);
  background: #fff;
  color: var(--ev-green);
  font: 700 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.ev-review-btn:hover {
  background: #edf6f0;
}

/* Pagination Footer */
.ev-footer {
  flex: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 10px;
}

.ev-footer-count {
  font-size: 12.5px;
  color: var(--ev-mut);
}

.ev-footer-count strong {
  color: var(--ev-ink);
}

.ev-footer-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Verify Client View */
.verify-card {
  background: #fff;
  border: 1px solid var(--ev-line);
  border-radius: 18px;
  padding: 38px 24px;
  box-shadow: 0 2px 10px rgba(15, 90, 44, 0.04);
}

.verify-hero {
  max-width: 520px;
  margin: 0 auto;
  text-align: center;
}

.verify-icon-box {
  width: 56px;
  height: 56px;
  margin: 0 auto 14px;
  border-radius: 14px;
  background: #e3eee7;
  color: var(--ev-green);
  display: grid;
  place-items: center;
}

.verify-icon-box svg {
  width: 28px;
  height: 28px;
  stroke: currentColor;
  stroke-width: 1.8;
  fill: none;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.verify-hero h2 {
  margin: 0;
  font-size: 20px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.verify-hero > p {
  margin: 6px 0 20px;
  font-size: 13px;
  color: var(--ev-mut);
}

.verify-form {
  text-align: left;
}

.verify-form label {
  display: block;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: var(--ev-mut);
  margin-bottom: 6px;
}

.verify-input-row {
  display: flex;
  gap: 10px;
}

.verify-input-row input {
  flex: 1;
  height: 44px;
  padding: 0 14px;
  border-radius: 11px;
  border: 1.5px solid #2b4435;
  font: 600 15px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
}

.verify-submit {
  height: 44px;
  padding: 0 22px;
}

.verify-hint {
  margin-top: 6px;
  font-size: 12px;
  color: var(--ev-mut);
}

.verify-divider {
  border-top: 1px dashed #cfe0d5;
  margin: 22px 0 16px;
}

.verify-qr-tip {
  margin: 0 0 12px;
  font-size: 13px;
  color: var(--ev-ink);
}

.verify-alert {
  max-width: 780px;
  margin: 18px auto 0;
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13px;
  font-weight: 600;
}

.verify-alert.is-error {
  background: #fef2f2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.verify-alert.is-empty {
  background: #f4f7f5;
  color: var(--ev-mut);
  border: 1px solid var(--ev-line);
}

.verify-result {
  max-width: 820px;
  margin: 22px auto 0;
}

.vr-client-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 16px 18px;
  background: #e9f2ec;
  border: 1px solid #d1e2d7;
  border-radius: 14px;
}

.vr-kicker {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: var(--ev-green);
}

.vr-client-banner h3 {
  margin: 2px 0;
  font-size: 18px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.vr-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  font-size: 12.5px;
  color: var(--ev-mut);
}

.vr-count-pill {
  padding: 5px 12px;
  border-radius: 999px;
  background: #fff;
  color: var(--ev-green-dark);
  font-size: 12px;
  font-weight: 700;
}

.vr-animals {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  margin-top: 12px;
}

.vr-animals-label {
  font-size: 12px;
  font-weight: 700;
  color: var(--ev-mut);
}

.vr-animal-chip {
  padding: 4px 10px;
  border-radius: 999px;
  background: #edf5ef;
  border: 1px solid #d2e2d7;
  font-size: 12px;
  font-weight: 600;
  color: var(--ev-ink);
}

.vr-list {
  display: grid;
  gap: 10px;
  margin-top: 14px;
}

.vr-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
  border: 1px solid var(--ev-line);
  border-radius: 14px;
  background: #fff;
}

.vr-item.is-pending {
  background: #fffbeb;
  box-shadow: inset 4px 0 0 #d97706;
}

.vr-item-top {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}

.vr-item-sub {
  margin-top: 4px;
  font-size: 12.5px;
  color: var(--ev-mut);
}

.vr-reg-pets,
.vr-reject-note {
  margin-top: 4px;
  font-size: 12px;
  color: var(--ev-ink);
}

.vr-reject-note {
  color: #991b1b;
}

.vr-item-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

/* Event Detail Sub-View */
.ev-detail-head {
  align-items: center;
}

.ed-title-wrap {
  display: flex;
  align-items: center;
  gap: 14px;
}

.ed-cal-box {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #dfeee4;
  color: var(--ev-green);
  display: grid;
  place-items: center;
  flex: none;
}

.ed-cal-box svg {
  width: 22px;
  height: 22px;
  stroke: currentColor;
  stroke-width: 1.9;
  fill: none;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.ed-summary-card {
  background: #e9f2ec;
  border: 1px solid #d1e0d6;
  border-radius: 14px;
  padding: 18px 22px;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px 22px;
  margin-bottom: 14px;
}

.ed-summary-cell {
  display: grid;
  gap: 4px;
}

.ed-label {
  display: block;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: var(--ev-mut);
}

.ed-val {
  font-size: 14.5px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.ed-status-banner {
  background: #fff;
  border: 1px solid var(--ev-line);
  border-radius: 14px;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  margin-bottom: 16px;
}

.ed-banner-text {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 13px;
  color: var(--ev-ink);
  line-height: 1.4;
}

.ed-banner-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.ed-chip-btn {
  height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  border: 0;
  font: 700 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
  white-space: nowrap;
}

.ed-chip-btn.is-locked-del {
  background: #fdeaea;
  color: #c26464;
}

.ed-chip-btn.is-locked-edit {
  background: #e6efe9;
  color: #5c7565;
}

.ed-reg-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.ed-reg-left {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.ed-reg-left h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.ed-pill {
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
}

.ed-pill.is-slots {
  background: #d1fae5;
  color: #065f46;
}

.ed-pill.is-pending {
  background: #fde68a;
  color: #92400e;
}

.ed-reg-filters {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.ed-reg-search {
  width: 210px;
  height: 36px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid var(--ev-line);
  background: #fff;
  font: 500 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
}

.ed-reg-select {
  height: 36px;
  padding: 0 10px;
  border-radius: 10px;
  border: 1px solid var(--ev-line);
  background: #fff;
  font: 600 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
}

/* Modals */
.ev-modal {
  --ev-green: #0f6534;
  --ev-green-dark: #13512b;
  --ev-line: #d4e0d8;
  --ev-ink: #17271e;
  --ev-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, -apple-system, sans-serif;
  color: var(--ev-ink);
  width: 560px;
  max-width: 94vw;
  background: #fff;
  border-radius: 18px;
  padding: 22px 24px;
  box-shadow: 0 24px 56px rgba(10, 32, 18, 0.25);
}

.ev-modal-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 16px;
}

.ev-modal-head h3 {
  margin: 0;
  font-size: 19px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.ev-modal-head p {
  margin: 3px 0 0;
  font-size: 12.5px;
  color: var(--ev-mut);
}

.ev-modal-close {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--ev-line);
  background: #fff;
  color: var(--ev-mut);
  cursor: pointer;
}

.ev-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.ev-span-2 {
  grid-column: span 2;
}

.ev-field {
  display: grid;
  gap: 5px;
}

.ev-combo { position: relative; }

.ev-combo-list {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  z-index: 30;
  margin: 4px 0 0;
  padding: 4px;
  list-style: none;
  max-height: 200px;
  overflow-y: auto;
  background: #fff;
  border: 1px solid var(--ev-line);
  border-radius: 12px;
  box-shadow: 0 14px 30px rgba(10, 32, 18, 0.18);
}

.ev-combo-list li {
  display: grid;
  gap: 2px;
  padding: 8px 10px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 13px;
}

.ev-combo-list li:hover { background: #edf6f0; }
.ev-combo-list li small { font-size: 11.5px; color: var(--ev-mut); }
.ev-combo-empty { color: var(--ev-mut); cursor: default !important; }

.ev-field span {
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.04em;
  color: var(--ev-mut);
}

.ev-field input,
.ev-field select,
.ev-field textarea {
  border-radius: 10px;
  border: 1px solid var(--ev-line);
  padding: 9px 11px;
  font: 500 13px/1.3 Figtree, Poppins, system-ui, sans-serif;
  color: var(--ev-ink);
  background: #fff;
}

.ev-modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 18px;
}

/* End Event Modal */
.ev-end-modal {
  --ev-green: #0f6534;
  --ev-green-dark: #13512b;
  --ev-line: #d4e0d8;
  --ev-ink: #17271e;
  --ev-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, -apple-system, sans-serif;
  color: var(--ev-ink);
  width: 440px;
  max-width: 92vw;
  background: #fff;
  border-radius: 20px;
  padding: 28px 26px 24px;
  text-align: center;
  box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
}

.ev-end-icon {
  width: 52px;
  height: 52px;
  margin: 0 auto 14px;
  border-radius: 50%;
  background: #fdeaea;
  display: grid;
  place-items: center;
}

.ev-end-square {
  width: 14px;
  height: 14px;
  border-radius: 2px;
  background: #b4231a;
}

.ev-end-modal h3 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: #b4231a;
}

.ev-end-warn {
  margin: 6px 0 10px;
  font-size: 13px;
  color: var(--ev-mut);
}

.ev-end-counts {
  font-size: 13px;
  color: var(--ev-ink);
  line-height: 1.5;
  margin-bottom: 18px;
}

.ev-end-counts p {
  margin: 4px 0;
}

.ev-end-footer {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

/* Review Modal */
.rev-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  padding: 14px;
  background: #f5f9f6;
  border: 1px solid #dce6df;
  border-radius: 12px;
}

.rev-animal-list,
.rev-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
  margin-top: 6px;
}

.rev-reject-box {
  margin-top: 14px;
}

.rev-chip {
  height: 32px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid var(--ev-line);
  background: #fff;
  font: 600 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
}

.rev-chip.active {
  background: #fdecea;
  border-color: #b4231a;
  color: #991b1b;
}

.rev-custom-input {
  width: 100%;
  margin-top: 8px;
  height: 38px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid var(--ev-line);
}

.rev-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 18px;
  flex-wrap: wrap;
}

.rev-footer-right {
  display: flex;
  gap: 8px;
}

/* Registration Detail Sub-View */
.rd-avatar-box {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #e3eee7;
  color: #4f3f86;
  display: grid;
  place-items: center;
  flex: none;
}

.rd-avatar-box svg {
  width: 24px;
  height: 24px;
  fill: currentColor;
}

.rd-name-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.rd-decision-banner {
  border-radius: 12px;
  padding: 14px 18px;
  margin-bottom: 18px;
  border: 1px solid var(--ev-line);
  background: #fff;
}

.rd-decision-banner.is-waiting {
  background: #fff5f5;
  border-color: #f5c2c2;
}

.rd-decision-banner.is-approved {
  background: #edf7f0;
  border-color: #bfe0ca;
}

.rd-decision-banner strong {
  display: block;
  font-size: 13.5px;
  font-weight: 800;
  color: var(--ev-ink);
}

.rd-decision-banner p {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--ev-mut);
}

.rd-animals-sec {
  display: grid;
  gap: 14px;
}

.rd-animals-head h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 800;
  color: var(--ev-green-dark);
}

.rd-animals-head p {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--ev-mut);
}

.rd-group-card {
  background: #e9f2ec;
  border: 1px solid #d1e0d6;
  border-radius: 16px;
  padding: 16px 18px;
}

.rd-group-top {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.rd-group-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #fff;
  color: #3f3d56;
  display: grid;
  place-items: center;
  box-shadow: 0 1px 4px rgba(15, 90, 44, 0.06);
}

.rd-group-icon.is-livestock {
  color: #b45309;
}

.rd-group-icon svg {
  width: 20px;
  height: 20px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.rd-group-top h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  color: var(--ev-green);
  line-height: 1.15;
}

.rd-group-top span {
  font-size: 12px;
  color: var(--ev-mut);
}

.rd-animal-cols,
.rd-animal-row {
  display: grid;
  grid-template-columns: 1.3fr 1.35fr 0.7fr 0.7fr 0.9fr 1.1fr 1fr;
  align-items: center;
  gap: 10px;
  padding-left: 16px;
  padding-right: 16px;
}

.rd-animal-cols {
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.04em;
  color: #46574d;
  padding-bottom: 8px;
}

.rd-animal-rows {
  display: grid;
  gap: 8px;
}

.rd-animal-row {
  width: 100%;
  text-align: left;
  background: #f5f9f6;
  border: 1px solid #d9e5dd;
  border-radius: 12px;
  padding-top: 12px;
  padding-bottom: 12px;
  font: 500 13px/1.2 Figtree, Poppins, system-ui, sans-serif;
  color: #1f2d25;
  cursor: pointer;
  transition: background-color 0.12s ease, border-color 0.12s ease;
}

.rd-animal-row:hover,
.rd-animal-row:focus-visible {
  background: #e3f1e8;
  border-color: #74b28d;
  outline: none;
}

.rd-animal-name {
  display: flex;
  align-items: center;
  gap: 10px;
}

.rd-animal-name i {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #dfeee4;
  color: var(--ev-green);
  font-style: normal;
  font-weight: 800;
  font-size: 12px;
  display: grid;
  place-items: center;
  flex: none;
}

.rd-animal-name strong {
  color: #14231a;
  font-weight: 800;
}

.rd-animal-empty {
  text-align: center;
  padding: 18px 12px;
  color: var(--ev-mut);
  font-size: 13px;
  font-weight: 600;
}

.rd-records-block {
  margin-top: 14px;
}

.rd-records-list {
  display: grid;
  gap: 8px;
  margin-top: 8px;
  max-height: 240px;
  overflow: auto;
}

.rd-record-item {
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid var(--ev-line);
  background: #f8fbf9;
}

.rd-record-top {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: 13px;
}

.rd-record-top span,
.rd-record-sub {
  font-size: 12px;
  color: var(--ev-mut);
}

/* QR Scanner */
.qr-stage {
  background: #0f172a;
  border-radius: 12px;
  overflow: hidden;
  aspect-ratio: 4 / 3;
}

.qr-video {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

@media (max-width: 1100px), (max-height: 520px) {
  .events-page.is-list-view {
    height: auto;
    min-height: 0;
    overflow: visible;
  }

  .ev-table-card {
    flex: none;
    max-height: 480px;
  }
}

@media (max-width: 900px) {
  .ed-summary-card {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .ed-status-banner {
    flex-direction: column;
    align-items: flex-start;
  }

  .rd-animal-cols {
    display: none;
  }

  .rd-animal-row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 12px;
  }
}

@media (max-width: 720px) {
  .events-page {
    padding: 16px;
  }

  .ev-head {
    flex-direction: column;
  }

  .ed-summary-card,
  .ev-form-grid,
  .rev-grid {
    grid-template-columns: 1fr;
  }

  .ev-span-2 {
    grid-column: span 1;
  }

  .verify-input-row {
    flex-direction: column;
  }
}
</style>
