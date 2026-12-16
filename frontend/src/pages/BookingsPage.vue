<template>
  <div class="bookings-page" :class="{ 'is-list-view': !verifyViewOpen && !detailViewOpen }">
    <!-- ==================== VERIFY CLIENT ID SUB-VIEW ==================== -->
    <template v-if="verifyViewOpen">
      <header class="bk-head">
        <div>
          <div class="bk-title-bar"></div>
          <h1>Verify Client ID</h1>
          <p class="bk-sub">Type the client's ID to check their booking, then approve or complete it.</p>
        </div>
        <div class="bk-actions">
          <button type="button" class="bk-btn bk-btn--outline" @click="closeVerifyView">
            ← Back
          </button>
        </div>
      </header>

      <section class="verify-card">
        <div class="verify-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24">
            <rect x="2.5" y="4.5" width="19" height="15" rx="2.5" />
            <circle cx="8.5" cy="11" r="2.2" />
            <path d="M5.5 16c.6-1.8 1.8-2.6 3-2.6s2.4.8 3 2.6M14 9.5h4.5M14 13h4.5" />
          </svg>
        </div>

        <h2>Enter Client ID</h2>
        <p class="verify-lead">Type the ID on the client's registration slip or pet card.</p>

        <div class="verify-form">
          <label class="verify-label" for="verify-id-input">CLIENT OR PET ID</label>
          <div class="verify-input-row">
            <input
              id="verify-id-input"
              v-model="verifyQuery"
              type="text"
              placeholder="CL-2026-0002"
              @keyup.enter="lookupClient"
            >
            <button
              type="button"
              class="bk-btn bk-btn--primary"
              :disabled="verifyLoading"
              @click="lookupClient"
            >
              {{ verifyLoading ? 'Checking…' : 'Verify' }}
            </button>
          </div>
          <div class="verify-hint">Checks all upcoming bookings</div>
        </div>

        <div class="verify-divider"></div>

        <div class="verify-qr-area">
          <p>📱 <b>Using a phone?</b> You can scan the QR code instead.</p>
          <button type="button" class="bk-btn bk-btn--green-outline" @click="openQrScanner">
            Scan QR code with camera
          </button>
        </div>

        <!-- Lookup Error -->
        <div v-if="verifyError" class="verify-alert verify-alert--error" role="alert">
          {{ verifyError }}
        </div>

        <!-- Lookup Result -->
        <div v-if="verifyResult?.client" class="verify-result">
          <div class="verify-client-head">
            <div>
              <div class="verify-client-name">{{ verifyResult.client.name }}</div>
              <div class="verify-client-meta">
                {{ verifyResult.client.client_code }} · {{ verifyResult.client.contact || 'No contact' }} · Brgy. {{ verifyResult.client.barangay }}
              </div>
            </div>
            <span class="bk-pill is-approved">Verified Client</span>
          </div>

          <div v-if="verifyResult.client.animals?.length" class="verify-animals">
            <div class="verify-sub-lbl">REGISTERED ANIMALS</div>
            <div class="verify-animal-chips">
              <span v-for="a in verifyResult.client.animals" :key="a.id" class="verify-chip">
                {{ a.name }} · {{ a.species }} ({{ a.animal_code || a.breed || 'Native' }})
              </span>
            </div>
          </div>

          <div class="verify-bookings">
            <div class="verify-sub-lbl">BOOKINGS ({{ verifyBookings.length }})</div>
            <div v-if="!verifyBookings.length" class="verify-empty-bookings">
              No bookings on file for this client yet.
            </div>
            <div v-else class="verify-booking-list">
              <div v-for="b in verifyBookings" :key="b.id" class="verify-booking-item">
                <div>
                  <div class="verify-booking-title">
                    <b>{{ b.booking_code }}</b> · {{ b.service }}
                    <span class="bk-pill" :class="statusPillClass(b.status)">{{ b.status }}</span>
                  </div>
                  <div class="verify-booking-meta">
                    {{ formatLongDate(b.booking_date) }} · {{ formatTimeRange(b.time_slot) }} · {{ b.visit_place }}
                    <span v-if="b.animals?.length"> · {{ b.animals.length }} animal(s)</span>
                  </div>
                </div>
                <div class="verify-booking-actions">
                  <button
                    v-if="b.status === 'Pending'"
                    type="button"
                    class="bk-btn bk-btn--primary bk-btn--sm"
                    :disabled="saving"
                    @click="approveBooking(b)"
                  >Approve</button>
                  <button
                    v-if="b.status === 'Approved'"
                    type="button"
                    class="bk-btn bk-btn--primary bk-btn--sm"
                    :disabled="saving"
                    @click="completeBooking(b)"
                  >Mark completed</button>
                  <button
                    v-if="b.status === 'Pending'"
                    type="button"
                    class="bk-btn bk-btn--danger-outline bk-btn--sm"
                    :disabled="saving"
                    @click="promptRejectOrCancel(b, 'Rejected')"
                  >Reject</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </template>

    <!-- ==================== CLIENT BOOKING DETAIL VIEW ==================== -->
    <template v-else-if="detailViewOpen && active">
      <header class="bd-head">
        <div class="bd-title-wrap">
          <div class="bd-avatar" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <circle cx="12" cy="8.2" r="3.6" />
              <path d="M5.5 19.5c.8-3.6 3.3-5.3 6.5-5.3s5.7 1.7 6.5 5.3" />
            </svg>
          </div>
          <div>
            <div class="bd-name-row">
              <h1>{{ active.client?.name || 'Client Booking' }}</h1>
              <span class="bk-pill" :class="statusPillClass(active.status)">{{ active.status }}</span>
            </div>
            <p class="bk-sub">Client booking · {{ active.client?.client_code || active.booking_code }}</p>
          </div>
        </div>

        <div class="bk-actions">
          <button type="button" class="bk-btn bk-btn--outline" @click="closeBookingDetail">
            ← Back to bookings
          </button>
          <template v-if="active.status === 'Pending'">
            <button
              type="button"
              class="bk-btn bk-btn--danger"
              :disabled="saving"
              @click="openReasonModal(active, 'Rejected')"
            >
              ✕ Reject
            </button>
            <button
              type="button"
              class="bk-btn bk-btn--primary"
              :disabled="saving"
              @click="approveBooking(active)"
            >
              ✓ Approve
            </button>
          </template>
          <template v-else-if="active.status === 'Approved'">
            <button
              type="button"
              class="bk-btn bk-btn--danger-outline"
              :disabled="saving"
              @click="openReasonModal(active, 'Cancelled')"
            >
              Cancel booking
            </button>
            <button
              type="button"
              class="bk-btn bk-btn--primary"
              :disabled="saving || !canComplete"
              :title="canComplete ? '' : 'Complete or reject each animal first'"
              @click="completeBooking(active)"
            >
              ✓ Mark as completed
            </button>
          </template>
        </div>
      </header>

      <!-- Info Summary Card -->
      <section class="bd-summary-card" aria-label="Booking summary">
        <div class="bd-summary-grid">
          <div class="bd-stat">
            <label>CLIENT ID</label>
            <strong>{{ active.client?.client_code || '—' }}</strong>
          </div>
          <div class="bd-stat">
            <label>FULL NAME</label>
            <strong>{{ active.client?.name || '—' }}</strong>
          </div>
          <div class="bd-stat">
            <label>SERVICE AVAILED</label>
            <strong>{{ active.service }}</strong>
          </div>

          <div class="bd-stat">
            <label>CONTACT NO.</label>
            <strong>{{ active.client?.contact || '—' }}</strong>
          </div>
          <div class="bd-stat">
            <label>DATE OF VISIT</label>
            <strong>{{ formatLongDate(active.booking_date) }}</strong>
          </div>
          <div class="bd-stat">
            <label>VISIT TYPE</label>
            <strong>{{ formatWhere(active) }}</strong>
          </div>

          <div class="bd-stat">
            <label>ADDRESS</label>
            <strong>{{ active.client?.address || (active.barangay ? `Brgy. ${active.barangay}` : '—') }}</strong>
          </div>
          <div class="bd-stat">
            <label>ANIMALS IN THIS BOOKING</label>
            <strong>{{ animalCount(active) }}</strong>
          </div>
          <div class="bd-stat">
            <label>SCHEDULE</label>
            <strong>{{ formatTimeRange(active.time_slot) }}</strong>
          </div>
        </div>

        <div v-if="active.notes || reasonOf(active)" class="bd-extra-notes">
          <div v-if="active.notes" class="bd-note-chip">
            <b>Notes:</b> {{ active.notes }}
          </div>
          <div v-if="reasonOf(active)" class="bd-note-chip is-danger">
            <b>{{ active.status === 'Rejected' ? 'Rejection reason:' : 'Reason:' }}</b> {{ reasonOf(active) }}
          </div>
        </div>
      </section>

      <!-- Animals in this booking -->
      <section class="bd-animals-sec" aria-label="Animals in this booking">
        <div class="bd-animals-head">
          <h2>Animals in this booking</h2>
          <p>Only the animals {{ active.client?.name || 'the client' }} registered in this booking. Click an animal to review, approve or reject it.</p>
        </div>

        <!-- Pet Group Card -->
        <div class="bd-group-card">
          <div class="bd-group-top">
            <div class="bd-group-icon" aria-hidden="true">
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
              <span>{{ petAnimals.length }} {{ petAnimals.length === 1 ? 'animal' : 'animals' }}</span>
            </div>
          </div>

          <div class="bd-animal-cols">
            <span>ANIMAL</span>
            <span>SPECIES · BREED</span>
            <span>SEX</span>
            <span>AGE</span>
            <span>TAG NO.</span>
            <span>DATE</span>
            <span>STATUS</span>
          </div>

          <div v-if="!petAnimals.length" class="bd-animal-empty">
            No pets in this booking
          </div>
          <div v-else class="bd-animal-rows">
            <div
              v-for="animal in petAnimals"
              :key="animal.id"
              class="bd-animal-row is-clickable"
              tabindex="0"
              @click="openAnimal(animal.id)"
              @keydown.enter.prevent="openAnimal(animal.id)"
            >
              <div class="bd-animal-name">
                <i aria-hidden="true">{{ initialLetter(animal.name) }}</i>
                <strong>{{ animal.name }}</strong>
              </div>
              <div>{{ animal.species }}{{ animal.breed ? ` · ${animal.breed}` : '' }}</div>
              <div>{{ formatSex(animal.sex) }}</div>
              <div>{{ animal.age || '—' }}</div>
              <div>{{ animal.animal_code || animal.id }}</div>
              <div>{{ formatLongDate(active.booking_date) }}</div>
              <div>
                <span class="bk-pill" :class="statusPillClass(animal.status || 'Pending')">
                  {{ animalBookingStatusLabel(animal.status || 'Pending') }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Livestock Group Card -->
        <div class="bd-group-card">
          <div class="bd-group-top">
            <div class="bd-group-icon is-livestock" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <path d="M3.5 11 12 4.5 20.5 11v8.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1z" />
                <path d="M9.5 20.5V14h5v6.5" />
              </svg>
            </div>
            <div>
              <h3>Livestock</h3>
              <span>{{ livestockAnimals.length }} {{ livestockAnimals.length === 1 ? 'animal' : 'animals' }}</span>
            </div>
          </div>

          <div class="bd-animal-cols">
            <span>ANIMAL</span>
            <span>SPECIES · BREED</span>
            <span>SEX</span>
            <span>AGE</span>
            <span>TAG NO.</span>
            <span>DATE</span>
            <span>STATUS</span>
          </div>

          <div v-if="!livestockAnimals.length" class="bd-animal-empty">
            No livestock in this booking
          </div>
          <div v-else class="bd-animal-rows">
            <div
              v-for="animal in livestockAnimals"
              :key="animal.id"
              class="bd-animal-row is-clickable"
              tabindex="0"
              @click="openAnimal(animal.id)"
              @keydown.enter.prevent="openAnimal(animal.id)"
            >
              <div class="bd-animal-name">
                <i aria-hidden="true">{{ initialLetter(animal.name) }}</i>
                <strong>{{ animal.name }}</strong>
              </div>
              <div>
                {{ animal.species }}{{ animal.breed ? ` · ${animal.breed}` : '' }}
                <span v-if="animal.headCount > 1"> ({{ animal.headCount }} heads)</span>
              </div>
              <div>{{ formatSex(animal.sex) }}</div>
              <div>{{ animal.age || '—' }}</div>
              <div>{{ animal.animal_code || animal.id }}</div>
              <div>{{ formatLongDate(active.booking_date) }}</div>
              <div>
                <span class="bk-pill" :class="statusPillClass(animal.status || 'Pending')">
                  {{ animalBookingStatusLabel(animal.status || 'Pending') }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </template>

    <!-- ==================== MAIN BOOKINGS VIEW ==================== -->
    <template v-else>
      <header class="bk-head">
        <div>
          <div class="bk-title-bar"></div>
          <div class="bk-title-row">
            <h1>Bookings</h1>
            <span class="bk-pending-badge">{{ pendingCount }} pending approval</span>
          </div>
          <p class="bk-sub">See who booked a visit, when they are coming, and what for. Click a name to review the booking.</p>
          <p class="bk-sec-sub">
            Office hours 8:00 AM – 5:00 PM · 1 hour per booking · Time slots stay locked until you turn them on in Manage Schedule
          </p>
        </div>

        <div class="bk-actions">
          <button type="button" class="bk-btn bk-btn--outline" @click="openVerifyView">
            <svg viewBox="0 0 20 20" aria-hidden="true">
              <rect x="2.5" y="4" width="15" height="12" rx="2" />
              <circle cx="7" cy="9.5" r="1.6" />
              <path d="M4.8 13.5c.5-1.3 1.4-1.9 2.2-1.9s1.7.6 2.2 1.9M11.5 8.5h3.5M11.5 11.5h3.5" />
            </svg>
            Check Client ID
          </button>
          <button type="button" class="bk-btn bk-btn--primary" @click="openNewBooking">
            + New Booking
          </button>
        </div>
      </header>

      <!-- Toolbar -->
      <section class="bk-toolbar" aria-label="Search, filters, and schedule controls">
        <div class="bk-toolbar-left">
          <label class="bk-search">
            <svg viewBox="0 0 20 20" aria-hidden="true">
              <circle cx="8.5" cy="8.5" r="5.5" />
              <path d="M12.8 12.8 17 17" />
            </svg>
            <input
              v-model="filters.q"
              type="text"
              placeholder="Search name, service, place, status, date..."
              aria-label="Search bookings"
              @input="debouncedLoad"
            >
            <button
              v-if="filters.q"
              type="button"
              class="bk-clear-q"
              aria-label="Clear search"
              @click="clearSearch"
            >×</button>
          </label>

          <div class="bk-filter-wrap" ref="filterWrap">
            <button
              type="button"
              class="bk-filter-btn"
              :class="{ 'is-active': filterOpen || hasActiveFilter }"
              aria-label="Filter bookings"
              :aria-expanded="String(filterOpen)"
              @click.stop="filterOpen = !filterOpen"
            >
              <svg viewBox="0 0 20 20" aria-hidden="true">
                <path d="M3 5.5h14M5.5 10h9M8 14.5h4" />
              </svg>
            </button>

            <!-- Show only... Filter Popover -->
            <div v-if="filterOpen" class="bk-filter-popover" role="dialog" aria-label="Filter bookings">
              <div class="bf-title">Show only...</div>

              <div class="bf-field">
                <label for="bf-status">STATUS</label>
                <select id="bf-status" v-model="filters.status" @change="loadAfterModelUpdate">
                  <option value="all">All</option>
                  <option value="Pending">Pending</option>
                  <option value="Approved">Approved</option>
                  <option value="Completed">Completed</option>
                  <option value="Cancelled">Cancelled</option>
                  <option value="Rejected">Rejected</option>
                </select>
              </div>

              <div class="bf-field">
                <label for="bf-where">WHERE</label>
                <select id="bf-where" v-model="filters.visit_place" @change="loadAfterModelUpdate">
                  <option value="all">All</option>
                  <option v-for="p in placeOptions" :key="p" :value="p">{{ p }}</option>
                </select>
              </div>

              <div class="bf-field">
                <label for="bf-service">SERVICE</label>
                <select id="bf-service" v-model="filters.service" @change="loadAfterModelUpdate">
                  <option value="all">All</option>
                  <option v-for="s in serviceOptions" :key="s" :value="s">{{ s }}</option>
                </select>
              </div>

              <div class="bf-field">
                <label for="bf-time">TIME OF DAY</label>
                <select id="bf-time" v-model="filters.time_of_day" @change="loadAfterModelUpdate">
                  <option value="all">All day</option>
                  <option value="morning">Morning (8:00 AM – 12:00 PM)</option>
                  <option value="afternoon">Afternoon (1:00 PM – 5:00 PM)</option>
                </select>
              </div>

              <button type="button" class="bf-clear" @click="clearFilters">
                Clear filters
              </button>
            </div>
          </div>
        </div>

        <div class="bk-toolbar-right">
          <div class="bk-dates">
            <input v-model="filters.from" type="date" aria-label="From date" @change="loadAfterModelUpdate">
            <span class="bk-date-sep">to</span>
            <input v-model="filters.to" type="date" aria-label="To date" @change="loadAfterModelUpdate">
            <button
              v-if="filters.from || filters.to"
              type="button"
              class="bk-date-reset"
              title="Clear date filter"
              aria-label="Clear date range"
              @click="clearDates"
            >×</button>
          </div>

          <button type="button" class="bk-btn bk-btn--primary" @click="openSchedule()">
            Manage Schedule
          </button>
        </div>
      </section>

      <div v-if="loadError" class="bk-error" role="alert">{{ loadError }}</div>

      <!-- Bookings Table -->
      <section class="bk-table-card" aria-label="Bookings table">
        <div class="bk-table-scroll">
          <table class="bk-table">
            <thead>
              <tr>
                <th>CLIENT NAME</th>
                <th>WHERE (VISIT)</th>
                <th>NO. OF ANIMALS</th>
                <th>SERVICE</th>
                <th>DATE &amp; TIME (1 HR)</th>
                <th>STATUS</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading && rows.length === 0">
                <td colspan="6" class="bk-empty">Loading bookings…</td>
              </tr>
              <tr v-else-if="rows.length === 0">
                <td colspan="6" class="bk-empty">No bookings match your current filters.</td>
              </tr>
              <tr
                v-for="row in rows"
                :key="row.id"
                class="bk-row"
                :class="{ 'is-pending': row.status === 'Pending' }"
                tabindex="0"
                @click="openBooking(row)"
                @keydown.enter.prevent="openBooking(row)"
              >
                <td class="col-client">
                  <span class="bk-client-name">{{ row.client?.name || '—' }}</span>
                </td>
                <td class="col-where">{{ formatWhere(row) }}</td>
                <td class="col-count">{{ animalCount(row) }}</td>
                <td class="col-service">{{ row.service }}</td>
                <td class="col-when">
                  <div class="bk-when-date">{{ formatLongDate(row.booking_date) }}</div>
                  <div class="bk-when-time">{{ formatTimeRange(row.time_slot) }}</div>
                </td>
                <td class="col-status">
                  <span class="bk-pill" :class="statusPillClass(row.status)">{{ row.status }}</span>
                  <div v-if="reasonOf(row) && (row.status === 'Cancelled' || row.status === 'Rejected')" class="bk-reason">
                    {{ reasonOf(row) }}
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Footer Pagination -->
      <footer class="bk-footer">
        <div class="bk-showing">
          Showing <b>{{ rows.length }}</b> of <b>{{ meta.total }}</b>
        </div>
        <div class="bk-footer-actions">
          <button
            v-if="limit > 10 && rows.length > 10"
            type="button"
            class="bk-btn bk-btn--outline"
            :disabled="loading"
            @click="showLess"
          >
            Show less
          </button>
          <button
            v-if="meta.has_more"
            type="button"
            class="bk-btn bk-btn--primary"
            :disabled="loading"
            @click="showMore"
          >
            {{ loading ? 'Loading…' : `Show ${Math.min(10, meta.total - rows.length)} more` }}
          </button>
        </div>
      </footer>
    </template>

    <!-- ==================== REJECT / CANCEL CONFIRMATION MODAL ==================== -->
    <div
      v-if="reasonModalOpen && reasonTarget"
      class="bk-modal-backdrop"
      role="dialog"
      aria-modal="true"
      :aria-label="`${reasonMode === 'Rejected' ? 'Reject' : 'Cancel'} booking`"
      @click.self="reasonModalOpen = false"
    >
      <div class="bk-modal bk-modal--decision">
        <div class="dec-icon is-danger" aria-hidden="true">×</div>
        <h3 class="dec-title is-danger">
          {{ reasonMode === 'Rejected' ? 'Reject this booking?' : 'Cancel this booking?' }}
        </h3>
        <p class="dec-sub">
          {{
            reasonMode === 'Rejected'
              ? 'Please tell us why you are rejecting this person.'
              : 'Please tell us why you are cancelling this booking.'
          }}
        </p>

        <div class="dec-summary">
          <strong>{{ reasonTarget.client?.name || 'Client' }}</strong>
          <span>
            {{ reasonTarget.client?.client_code || reasonTarget.booking_code }} · {{ reasonTarget.service }} · {{ formatTimeRange(reasonTarget.time_slot) }}
          </span>
        </div>

        <div class="dec-reason-sec">
          <label>{{ reasonMode === 'Rejected' ? 'REASON FOR REJECTING' : 'REASON FOR CANCELLING' }}</label>
          <div class="dec-pills">
            <button
              v-for="opt in rejectReasonOptions"
              :key="opt"
              type="button"
              class="dec-pill"
              :class="{ active: selectedReasonChip === opt }"
              @click="selectReasonChip(opt)"
            >
              {{ opt }}
            </button>
          </div>
          <input
            v-if="selectedReasonChip === 'Other'"
            v-model="customReasonInput"
            type="text"
            class="dec-custom-input"
            placeholder="Type your reason..."
          >
        </div>

        <div class="dec-footer">
          <button type="button" class="bk-btn bk-btn--outline" @click="reasonModalOpen = false">Cancel</button>
          <button
            type="button"
            class="bk-btn bk-btn--danger"
            :disabled="saving"
            @click="confirmReasonStatus"
          >
            {{ saving ? 'Saving…' : (reasonMode === 'Rejected' ? 'Reject' : 'Confirm cancel') }}
          </button>
        </div>
      </div>
    </div>

    <!-- ==================== BOOKING STATUS CONFIRMED MODAL ==================== -->
    <div
      v-if="statusDoneModal.open"
      class="bk-modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-label="Booking updated"
      @click.self="statusDoneModal.open = false"
    >
      <div class="bk-modal bk-modal--confirmed">
        <div class="dec-icon is-success" aria-hidden="true">✓</div>
        <h3 class="dec-title is-success">{{ statusDoneModal.title }}</h3>
        <p class="dec-sub">{{ statusDoneModal.message }}</p>
        <button type="button" class="bk-btn bk-btn--primary dec-ok-btn" @click="statusDoneModal.open = false">
          OK
        </button>
      </div>
    </div>

    <!-- ==================== NEW BOOKING MODAL ==================== -->
    <div
      v-if="newOpen"
      class="bk-modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-label="New Booking"
      @click.self="newOpen = false"
    >
      <div class="bk-modal">
        <div class="bm-head">
          <div>
            <h3>New Booking</h3>
            <p>Book a visit for a client who is already registered.</p>
          </div>
          <button type="button" class="bm-close" aria-label="Close" @click="newOpen = false">×</button>
        </div>

        <form @submit.prevent="createBooking">
          <div class="bm-body bm-form">
            <div class="bm-field">
              <label for="nb-client">Client <span>*</span></label>
              <select id="nb-client" v-model="newForm.client_id" @change="onClientPicked">
                <option :value="null">Select a client</option>
                <option v-for="c in clients" :key="c.id" :value="c.id">
                  {{ c.name }} ({{ c.client_code }})
                </option>
              </select>
            </div>

            <div class="bm-field">
              <label for="nb-site">Site <span>*</span></label>
              <select id="nb-site" v-model="newForm.visit_place">
                <option value="">Select a site</option>
                <option value="City Veterinary Office">City Veterinary Office</option>
                <option value="Home Visit">Home Visit</option>
                <option value="Barangay">Barangay</option>
              </select>
            </div>

            <div class="bm-field">
              <label>Registered animals <span>*</span></label>
              <div v-if="!newForm.client_id" class="nb-animals-empty">
                Pick a client first
              </div>
              <div v-else-if="!selectedClientAnimals.length" class="nb-animals-empty">
                This client has no registered animals yet.
              </div>
              <div v-else class="nb-animals-list">
                <label
                  v-for="a in selectedClientAnimals"
                  :key="a.id"
                  class="nb-animal-opt"
                  :class="{ selected: newForm.animal_ids.includes(a.id) }"
                >
                  <input
                    v-model="newForm.animal_ids"
                    type="checkbox"
                    :value="a.id"
                  >
                  <span>{{ a.name }} · {{ a.species }}</span>
                </label>
              </div>
              <small class="bm-helper">Select every animal the client is bringing.</small>
            </div>

            <div class="bm-field">
              <label for="nb-service">Service type <span>*</span></label>
              <select id="nb-service" v-model="newForm.service" @change="syncProgramFromService">
                <option value="">Select service type</option>
                <option v-for="svc in bookingServiceOptions" :key="svc" :value="svc">{{ svc }}</option>
              </select>
            </div>

            <div class="bm-field">
              <label for="nb-date">Date <span>*</span></label>
              <input id="nb-date" v-model="newForm.booking_date" type="date" @change="loadNewBookingSlots">
            </div>

            <div class="bm-field">
              <label for="nb-time">Time <span>*</span></label>
              <select id="nb-time" v-model="newForm.time_slot" :disabled="!newForm.booking_date || !openSlotsForNewDate.length">
                <option value="">
                  {{
                    !newForm.booking_date
                      ? 'Pick a date to see the available times'
                      : openSlotsForNewDate.length
                        ? 'Select an available 1-hour slot'
                        : 'No open hours on this date'
                  }}
                </option>
                <option v-for="s in openSlotsForNewDate" :key="s.time_slot" :value="s.time_slot">
                  {{ formatTimeRange(s.time_slot) }}{{ s.booking_count ? ` (${s.booking_count} booked)` : '' }}
                </option>
              </select>
              <small v-if="!newForm.booking_date" class="bm-helper">Pick a date to see the available times.</small>
              <div v-else-if="!openSlotsForNewDate.length" class="nb-locked-hint">
                All hours on this date are locked.
                <button type="button" @click="jumpToManageSchedule">Turn hours on in Manage Schedule</button>
              </div>
            </div>

            <div class="bm-field">
              <label for="nb-notes">Notes</label>
              <textarea
                id="nb-notes"
                v-model="newForm.notes"
                rows="3"
                placeholder="Anything the vet should know (optional)"
              ></textarea>
            </div>
          </div>

          <div class="bm-footer">
            <button type="button" class="bk-btn bk-btn--outline" @click="newOpen = false">Cancel</button>
            <button type="submit" class="bk-btn bk-btn--primary" :disabled="saving">
              {{ saving ? 'Saving…' : 'Create booking' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ==================== MANAGE SCHEDULE MODAL ==================== -->
    <div
      v-if="scheduleOpen"
      class="bk-modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-label="Manage Schedule"
      @click.self="scheduleOpen = false"
    >
      <div class="bk-modal bk-modal--schedule">
        <div class="bm-head">
          <div>
            <h3>Manage Schedule</h3>
            <p>
              Every time slot is off by default, so clients see no available appointments (locked). Turn on only the hours clients may book.
            </p>
          </div>
          <button type="button" class="bm-close" aria-label="Close" @click="scheduleOpen = false">×</button>
        </div>

        <div class="ms-date-nav">
          <button type="button" class="ms-day-btn" aria-label="Previous day" @click="shiftScheduleDate(-1)">‹</button>
          <input v-model="scheduleDate" type="date" aria-label="Schedule date" @change="loadSchedule">
          <button type="button" class="ms-day-btn" aria-label="Next day" @click="shiftScheduleDate(1)">›</button>
        </div>

        <div class="ms-summary">
          <span><b>{{ scheduleOpenCount }} of {{ scheduleSlots.length || 7 }} hours open</b> · 8:00 AM – 5:00 PM</span>
          <button type="button" class="ms-toggle-all" @click="toggleAllScheduleSlots">
            {{ allScheduleOpen ? 'Turn all off' : 'Turn all on' }}
          </button>
        </div>

        <div class="ms-body">
          <div v-if="scheduleLoading" class="ms-loading">Loading schedule…</div>
          <template v-else>
            <div class="ms-group-lbl">MORNING</div>
            <div class="ms-slot-list">
              <div
                v-for="slot in morningSlots"
                :key="slot.time_slot"
                class="ms-slot-card"
                :class="{ 'is-open': slot.is_open }"
              >
                <div class="ms-slot-icon" :class="{ 'is-open': slot.is_open }" aria-hidden="true">
                  <svg v-if="slot.is_open" viewBox="0 0 20 20">
                    <rect x="4" y="9" width="12" height="8.5" rx="2" />
                    <path d="M7 9V6.5a3 3 0 0 1 5.6-1.5" />
                  </svg>
                  <svg v-else viewBox="0 0 20 20">
                    <rect x="4" y="9" width="12" height="8.5" rx="2" />
                    <path d="M7 9V6.5a3 3 0 0 1 6 0V9" />
                  </svg>
                </div>

                <div class="ms-slot-info">
                  <strong>{{ formatTimeRange(slot.time_slot) }}</strong>
                  <span>
                    {{ slot.is_open ? 'Open · clients can book this hour' : "Locked · clients can't book this hour" }}
                    <template v-if="slot.booking_count > 0">
                      · {{ slot.booking_count }} {{ slot.booking_count === 1 ? 'booking' : 'bookings' }} already on file
                    </template>
                  </span>
                </div>

                <div class="ms-slot-ctrl">
                  <span>{{ slot.is_open ? 'On' : 'Off' }}</span>
                  <button
                    type="button"
                    role="switch"
                    class="ms-switch"
                    :class="{ 'is-on': slot.is_open }"
                    :aria-checked="String(slot.is_open)"
                    :aria-label="`Toggle ${formatTimeRange(slot.time_slot)}`"
                    @click="slot.is_open = !slot.is_open"
                  >
                    <i></i>
                  </button>
                </div>
              </div>
            </div>

            <div class="ms-lunch">Lunch break · 11:00 AM – 1:00 PM · no bookings</div>

            <div class="ms-group-lbl">AFTERNOON</div>
            <div class="ms-slot-list">
              <div
                v-for="slot in afternoonSlots"
                :key="slot.time_slot"
                class="ms-slot-card"
                :class="{ 'is-open': slot.is_open }"
              >
                <div class="ms-slot-icon" :class="{ 'is-open': slot.is_open }" aria-hidden="true">
                  <svg v-if="slot.is_open" viewBox="0 0 20 20">
                    <rect x="4" y="9" width="12" height="8.5" rx="2" />
                    <path d="M7 9V6.5a3 3 0 0 1 5.6-1.5" />
                  </svg>
                  <svg v-else viewBox="0 0 20 20">
                    <rect x="4" y="9" width="12" height="8.5" rx="2" />
                    <path d="M7 9V6.5a3 3 0 0 1 6 0V9" />
                  </svg>
                </div>

                <div class="ms-slot-info">
                  <strong>{{ formatTimeRange(slot.time_slot) }}</strong>
                  <span>
                    {{ slot.is_open ? 'Open · clients can book this hour' : "Locked · clients can't book this hour" }}
                    <template v-if="slot.booking_count > 0">
                      · {{ slot.booking_count }} {{ slot.booking_count === 1 ? 'booking' : 'bookings' }} already on file
                    </template>
                  </span>
                </div>

                <div class="ms-slot-ctrl">
                  <span>{{ slot.is_open ? 'On' : 'Off' }}</span>
                  <button
                    type="button"
                    role="switch"
                    class="ms-switch"
                    :class="{ 'is-on': slot.is_open }"
                    :aria-checked="String(slot.is_open)"
                    :aria-label="`Toggle ${formatTimeRange(slot.time_slot)}`"
                    @click="slot.is_open = !slot.is_open"
                  >
                    <i></i>
                  </button>
                </div>
              </div>
            </div>
          </template>
        </div>

        <div class="bm-footer">
          <button type="button" class="bk-btn bk-btn--outline" @click="scheduleOpen = false">Cancel</button>
          <button type="button" class="bk-btn bk-btn--primary" :disabled="scheduleSaving" @click="saveSchedule">
            {{ scheduleSaving ? 'Saving…' : 'Save changes' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ==================== QR SCANNER MODAL ==================== -->
    <div
      v-if="qrModalOpen"
      class="bk-modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-label="Scan QR Code"
      @click.self="closeQrScanner"
    >
      <div class="bk-modal bk-modal--qr">
        <div class="bm-head">
          <div>
            <h3>Scan Client QR Code</h3>
            <p>Point your camera at the client's registration slip QR code.</p>
          </div>
          <button type="button" class="bm-close" aria-label="Close" @click="closeQrScanner">×</button>
        </div>
        <div class="bm-body">
          <video ref="qrVideoEl" class="qr-video" autoplay muted playsinline></video>
          <p v-if="qrError" class="qr-err">{{ qrError }}</p>
        </div>
        <div class="bm-footer">
          <button type="button" class="bk-btn bk-btn--outline" @click="closeQrScanner">Close</button>
        </div>
      </div>
    </div>

    <!-- ==================== APPROVAL + ANIMAL WORKFLOW DIALOGS ==================== -->
    <ApproveBookingDialog
      v-model="approveOpen"
      :booking="approveTarget"
      :saving="saving"
      @confirm="confirmApprove"
    />
    <AnimalWorkflowDialogs
      ref="animalDialogs"
      :booking="active"
      :saving="saving"
      @change="onAnimalChange"
    />
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { bookingsApi, clientsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'
// Adjust these two paths to wherever the dialogs live in your project
import ApproveBookingDialog from '@/components/bookings/ApproveBookingDialog.vue'
import AnimalWorkflowDialogs from '@/components/bookings/AnimalWorkflowDialogs.vue'

const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const scheduleLoading = ref(false)
const scheduleSaving = ref(false)
const loadError = ref('')

const rows = ref([])
const limit = ref(10)
const meta = reactive({
  total: 0,
  total_all: 0,
  showing: 0,
  has_more: false,
})
const pendingCount = ref(0)
const placeOptions = ref(['City Veterinary Office', 'Home Visit', 'Barangay'])
const serviceOptions = ref([])
const clients = ref([])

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

const filterOpen = ref(false)
const filterWrap = ref(null)

const detailViewOpen = ref(false)
const active = ref(null)
const reasonModalOpen = ref(false)
const reasonTarget = ref(null)
const reasonMode = ref('Rejected')
const selectedReasonChip = ref('Slot unavailable')
const customReasonInput = ref('')
const statusDoneModal = reactive({
  open: false,
  title: '',
  message: '',
})

// Approval (medicine + lot, or plain confirm) and per-animal dialogs
const approveOpen = ref(false)
const approveTarget = ref(null)
const animalDialogs = ref(null)

const rejectReasonOptions = ['Slot unavailable', 'Incomplete info', 'Duplicate', 'Other']

const newOpen = ref(false)
const openSlotsForNewDate = ref([])

const scheduleOpen = ref(false)
const scheduleDate = ref(new Date().toISOString().slice(0, 10))
const scheduleSlots = ref([])

const bookingServiceOptions = [
  'Anti-rabies vaccination',
  'Spay / neuter',
  'Deworming and vitamins',
  'Livestock health checkup',
  'Vaccination',
  'Check-up',
  'Dental Cleaning',
  'Grooming',
]

const filters = reactive({
  q: '',
  status: 'all',
  visit_place: 'all',
  service: 'all',
  time_of_day: 'all',
  from: '',
  to: '',
})

const newForm = reactive({
  client_id: null,
  animal_ids: [],
  program: 'v',
  service: '',
  visit_place: '',
  booking_date: '',
  time_slot: '',
  notes: '',
})

let searchTimer = null

const hasActiveFilter = computed(() => (
  filters.status !== 'all'
  || filters.visit_place !== 'all'
  || filters.service !== 'all'
  || filters.time_of_day !== 'all'
))

const verifyBookings = computed(() => verifyResult.value?.bookings || [])

const selectedClientAnimals = computed(() => {
  const c = clients.value.find((x) => x.id === newForm.client_id)
  return c?.animals || []
})

const morningSlots = computed(() => scheduleSlots.value.filter((s) => s.period === 'morning'))
const afternoonSlots = computed(() => scheduleSlots.value.filter((s) => s.period === 'afternoon'))
const scheduleOpenCount = computed(() => scheduleSlots.value.filter((s) => s.is_open).length)
const allScheduleOpen = computed(() => scheduleSlots.value.length > 0 && scheduleOpenCount.value === scheduleSlots.value.length)

const petAnimals = computed(() => (active.value?.animals || []).filter((a) => a.category !== 'livestock'))
const livestockAnimals = computed(() => (active.value?.animals || []).filter((a) => a.category === 'livestock'))

// A booking can be completed once every animal is Completed or Rejected
// and at least one is Completed (same rule the server enforces)
const canComplete = computed(() => {
  const list = active.value?.animals || []
  if (!list.length) return true
  const s = list.map((a) => a.status || 'Pending')
  return !s.some((x) => x === 'Pending' || x === 'Approved') && s.includes('Completed')
})

function initialLetter(name) {
  return String(name || '?').trim().charAt(0).toUpperCase() || '?'
}

function formatSex(sex) {
  if (sex === 'M') return 'Male'
  if (sex === 'F') return 'Female'
  return sex || '—'
}

function animalBookingStatusLabel(status) {
  if (status === 'Pending') return 'Pending approval'
  return status || 'Pending approval'
}

function statusPillClass(status) {
  if (status === 'Pending') return 'is-pending'
  if (status === 'Approved') return 'is-approved'
  if (status === 'Completed') return 'is-completed'
  if (status === 'Rejected') return 'is-rejected'
  return 'is-cancelled'
}

// The server stores the booking's reason in `reason`; older code read `rejection_reason`
function reasonOf(b) {
  return b?.rejection_reason || b?.reason || ''
}

function animalCount(row) {
  if (Array.isArray(row.animals) && row.animals.length > 0) return row.animals.length
  if (Array.isArray(row.animal_ids) && row.animal_ids.length > 0) return row.animal_ids.length
  return 1
}

function formatWhere(row) {
  const place = row.visit_place || 'City Veterinary Office'
  return row.barangay ? `${place} · ${row.barangay}` : place
}

function formatLongDate(value) {
  if (!value) return '—'
  const iso = String(value).slice(0, 10)
  const d = new Date(`${iso}T00:00:00`)
  if (Number.isNaN(d.getTime())) return String(value)
  return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })
}

function formatTimeRange(slot) {
  if (!slot) return '—'
  // Convert "08:00 AM - 09:00 AM" or "01:00 PM - 02:00 PM" -> "8:00–9:00 AM" / "1:00–2:00 PM"
  const match = String(slot).match(/^0?(\d{1,2}:\d{2})\s*(AM|PM)\s*-\s*0?(\d{1,2}:\d{2})\s*(AM|PM)$/i)
  if (!match) return slot
  const [, start, startMer, end, endMer] = match
  if (startMer.toUpperCase() === endMer.toUpperCase()) {
    return `${start}–${end} ${endMer.toUpperCase()}`
  }
  return `${start} ${startMer.toUpperCase()}–${end} ${endMer.toUpperCase()}`
}

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const res = await bookingsApi.list({
      q: filters.q || undefined,
      status: filters.status,
      visit_place: filters.visit_place,
      service: filters.service,
      time_of_day: filters.time_of_day,
      from: filters.from || undefined,
      to: filters.to || undefined,
      limit: limit.value,
    })
    rows.value = res.data || []
    const m = res.meta || {}
    meta.total = m.total ?? rows.value.length
    meta.total_all = m.total_all ?? meta.total
    meta.showing = m.showing ?? rows.value.length
    meta.has_more = Boolean(m.has_more)
    pendingCount.value = m.pending_count ?? rows.value.filter((r) => r.status === 'Pending').length
    if (Array.isArray(m.places) && m.places.length > 0) {
      placeOptions.value = m.places
    }
    if (Array.isArray(m.services) && m.services.length > 0) {
      serviceOptions.value = m.services
    }
  } catch (err) {
    loadError.value = err?.response?.data?.message || err?.message || 'Unable to load bookings.'
  } finally {
    loading.value = false
  }
}

function reloadFromStart() {
  limit.value = 10
  load()
}

function loadAfterModelUpdate() {
  nextTick(reloadFromStart)
}

function debouncedLoad() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    reloadFromStart()
  }, 220)
}

function clearSearch() {
  filters.q = ''
  reloadFromStart()
}

function clearDates() {
  filters.from = ''
  filters.to = ''
  reloadFromStart()
}

function clearFilters() {
  filters.status = 'all'
  filters.visit_place = 'all'
  filters.service = 'all'
  filters.time_of_day = 'all'
  filterOpen.value = false
  reloadFromStart()
}

function showMore() {
  limit.value += 10
  load()
}

function showLess() {
  limit.value = 10
  load()
}

function openBooking(row) {
  active.value = row
  detailViewOpen.value = true
}

function closeBookingDetail() {
  detailViewOpen.value = false
  reasonModalOpen.value = false
  statusDoneModal.open = false
}

function openReasonModal(row, mode = 'Rejected') {
  reasonTarget.value = row
  reasonMode.value = mode
  selectedReasonChip.value = 'Slot unavailable'
  customReasonInput.value = ''
  reasonModalOpen.value = true
}

function selectReasonChip(opt) {
  selectedReasonChip.value = opt
}

async function confirmReasonStatus() {
  if (!reasonTarget.value || !reasonMode.value) return
  const reason = selectedReasonChip.value === 'Other'
    ? (customReasonInput.value.trim() || 'Other')
    : selectedReasonChip.value
  await updateBookingStatus(reasonTarget.value, reasonMode.value, reason)
}

// Opens the approval dialog: medicine + lot for Vaccination/Castration, plain confirm otherwise
function approveBooking(row) {
  // The Check Client ID list has no client relation on its bookings
  approveTarget.value = row.client ? row : { ...row, client: verifyResult.value?.client }
  approveOpen.value = true
}

async function confirmApprove(medicine) {
  const row = approveTarget.value
  if (!row) return
  const updated = await updateBookingStatus(row, 'Approved', null, medicine)
  if (!updated) return
  approveOpen.value = false
  const clientName = updated.client?.name || row.client?.name || 'The client'
  statusDoneModal.title = 'Booking approved'
  statusDoneModal.message = `${clientName}'s booking is now approved. After the visit, tap "Mark as completed".`
  statusDoneModal.open = true
}

async function completeBooking(row) {
  const updated = await updateBookingStatus(row, 'Completed')
  if (updated) {
    const clientName = updated.client?.name || 'The client'
    statusDoneModal.title = 'Booking completed'
    statusDoneModal.message = `${clientName}'s booking has been marked as completed.`
    statusDoneModal.open = true
  }
}

// `extra` carries stock_item_id / stock_batch_id when approving a medicine service
async function updateBookingStatus(row, status, reason = null, extra = {}) {
  saving.value = true
  try {
    const res = await bookingsApi.updateStatus(row.id, { status, rejection_reason: reason, ...extra })
    const updatedBooking = res.data
    reasonModalOpen.value = false

    if (active.value?.id === row.id) {
      active.value = updatedBooking
    }
    if (verifyViewOpen.value && verifyResult.value?.bookings) {
      verifyResult.value = {
        ...verifyResult.value,
        bookings: verifyResult.value.bookings.map((b) => (b.id === row.id ? updatedBooking : b)),
      }
    }
    ui.toast(`Booking ${row.booking_code} marked as ${status}.`)
    await load()
    return updatedBooking
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Unable to update booking status.', 'negative')
    return null
  } finally {
    saving.value = false
  }
}

function promptRejectOrCancel(row, status) {
  openReasonModal(row, status)
}

/* ---------- Animal approve / reject / complete ---------- */
function openAnimal(animalId) {
  animalDialogs.value?.open(animalId)
}

async function onAnimalChange({ animalId, status, reason }) {
  if (!active.value) return
  saving.value = true
  try {
    const res = await bookingsApi.updateAnimalStatus(active.value.id, animalId, { status, reason })
    const updatedBooking = res.data
    active.value = updatedBooking
    rows.value = rows.value.map((r) => (r.id === updatedBooking.id ? updatedBooking : r))
    animalDialogs.value?.done()
    ui.toast(`Animal ${status.toLowerCase()}.`)
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Unable to update animal.', 'negative')
  } finally {
    saving.value = false
  }
}

/* ---------- New Booking ---------- */
async function openNewBooking() {
  if (!clients.value.length) {
    try {
      const res = await clientsApi.list()
      clients.value = res.data || []
    } catch {
      ui.toast('Unable to load clients list.', 'negative')
      return
    }
  }
  Object.assign(newForm, {
    client_id: null,
    animal_ids: [],
    program: 'v',
    service: '',
    visit_place: '',
    booking_date: '',
    time_slot: '',
    notes: '',
  })
  openSlotsForNewDate.value = []
  newOpen.value = true
}

function onClientPicked() {
  newForm.animal_ids = selectedClientAnimals.value.slice(0, 1).map((a) => a.id)
}

function syncProgramFromService() {
  const s = newForm.service.toLowerCase()
  if (s.includes('spay') || s.includes('neuter')) newForm.program = 'c'
  else if (s.includes('deworm') || s.includes('livestock')) newForm.program = 'l'
  else newForm.program = 'v'
}

async function loadNewBookingSlots() {
  newForm.time_slot = ''
  if (!newForm.booking_date) {
    openSlotsForNewDate.value = []
    return
  }
  try {
    const res = await bookingsApi.schedule(newForm.booking_date)
    openSlotsForNewDate.value = (res.slots || []).filter((s) => s.is_open)
  } catch {
    openSlotsForNewDate.value = []
  }
}

function jumpToManageSchedule() {
  const targetDate = newForm.booking_date || scheduleDate.value
  newOpen.value = false
  openSchedule(targetDate)
}

async function createBooking() {
  if (!newForm.client_id || !newForm.visit_place || !newForm.animal_ids.length || !newForm.service || !newForm.booking_date || !newForm.time_slot) {
    ui.toast('Please complete all required booking fields.', 'warning')
    return
  }
  saving.value = true
  try {
    await bookingsApi.create(newForm)
    newOpen.value = false
    ui.toast('Booking created.')
    await load()
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Could not create booking.', 'negative')
  } finally {
    saving.value = false
  }
}

/* ---------- Manage Schedule ---------- */
async function openSchedule(dateStr) {
  if (typeof dateStr === 'string' && dateStr) {
    scheduleDate.value = dateStr
  }
  scheduleOpen.value = true
  await loadSchedule()
}

async function loadSchedule() {
  scheduleLoading.value = true
  try {
    const res = await bookingsApi.schedule(scheduleDate.value)
    scheduleSlots.value = (res.slots || []).map((s) => ({
      ...s,
      is_open: Boolean(s.is_open ?? !s.is_blocked),
    }))
  } finally {
    scheduleLoading.value = false
  }
}

function shiftScheduleDate(delta) {
  const d = new Date(`${scheduleDate.value}T00:00:00`)
  if (Number.isNaN(d.getTime())) return
  d.setDate(d.getDate() + delta)
  scheduleDate.value = d.toISOString().slice(0, 10)
  loadSchedule()
}

function toggleAllScheduleSlots() {
  const target = !allScheduleOpen.value
  scheduleSlots.value.forEach((s) => {
    s.is_open = target
  })
}

async function saveSchedule() {
  scheduleSaving.value = true
  try {
    await bookingsApi.saveScheduleBatch({
      schedule_date: scheduleDate.value,
      slots: scheduleSlots.value.map((s) => ({
        time_slot: s.time_slot,
        is_open: Boolean(s.is_open),
      })),
    })
    scheduleOpen.value = false
    ui.toast(`Schedule saved for ${formatLongDate(scheduleDate.value)}.`)
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Unable to save schedule.', 'negative')
  } finally {
    scheduleSaving.value = false
  }
}

/* ---------- Verify Client ID + QR Scanner ---------- */
function openVerifyView() {
  verifyQuery.value = ''
  verifyError.value = ''
  verifyResult.value = null
  verifyViewOpen.value = true
}

function closeVerifyView() {
  closeQrScanner()
  verifyViewOpen.value = false
}

async function lookupClient() {
  const q = verifyQuery.value.trim()
  if (!q) {
    verifyError.value = 'Enter a client or pet ID first.'
    verifyResult.value = null
    return
  }
  verifyLoading.value = true
  verifyError.value = ''
  verifyResult.value = null
  try {
    verifyResult.value = await bookingsApi.verifyClient(q)
  } catch (err) {
    verifyError.value = err?.response?.data?.message || 'No client or pet found for that ID.'
  } finally {
    verifyLoading.value = false
  }
}

async function openQrScanner() {
  qrError.value = ''
  qrModalOpen.value = true
  await nextTick()

  if (!navigator.mediaDevices?.getUserMedia) {
    qrError.value = 'Camera access is not available in this browser.'
    return
  }

  try {
    qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
    if (qrVideoEl.value) {
      qrVideoEl.value.srcObject = qrStream
    }

    if ('BarcodeDetector' in window) {
      const detector = new window.BarcodeDetector({ formats: ['qr_code'] })
      qrTimer = setInterval(async () => {
        if (!qrVideoEl.value || qrVideoEl.value.readyState < 2) return
        try {
          const codes = await detector.detect(qrVideoEl.value)
          if (codes.length > 0 && codes[0].rawValue) {
            verifyQuery.value = codes[0].rawValue.trim()
            closeQrScanner()
            await lookupClient()
          }
        } catch {
          // ignore frame detection error
        }
      }, 350)
    } else {
      qrError.value = 'Camera opened, but automatic QR detection is not supported in this browser. Please type the ID manually.'
    }
  } catch {
    qrError.value = 'Unable to access camera. Check browser permissions or type the ID manually.'
  }
}

function closeQrScanner() {
  if (qrTimer) {
    clearInterval(qrTimer)
    qrTimer = null
  }
  if (qrStream) {
    qrStream.getTracks().forEach((t) => t.stop())
    qrStream = null
  }
  qrModalOpen.value = false
}

function onOutsideClick(e) {
  if (filterOpen.value && filterWrap.value && !filterWrap.value.contains(e.target)) {
    filterOpen.value = false
  }
}

function onKeyDown(e) {
  if (e.key === 'Escape') {
    if (qrModalOpen.value) closeQrScanner()
    else if (statusDoneModal.open) statusDoneModal.open = false
    else if (reasonModalOpen.value) reasonModalOpen.value = false
    else if (scheduleOpen.value) scheduleOpen.value = false
    else if (newOpen.value) newOpen.value = false
    else if (filterOpen.value) filterOpen.value = false
  }
}

onMounted(() => {
  load()
  document.addEventListener('click', onOutsideClick)
  document.addEventListener('keydown', onKeyDown)
})

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
  closeQrScanner()
  document.removeEventListener('click', onOutsideClick)
  document.removeEventListener('keydown', onKeyDown)
})
</script>

<style scoped>
.bookings-page {
  --bk-green: #136c3a;
  --bk-green-dark: #0e5230;
  --bk-ink: #17261d;
  --bk-mut: #66756c;
  --bk-line: #dce5df;
  display: flex;
  flex-direction: column;
  min-height: 100%;
  color: var(--bk-ink);
  font-family: Figtree, Poppins, system-ui, sans-serif;
}

.bookings-page.is-list-view {
  height: calc(var(--vrms-vh, 100vh) - 34px);
  min-height: 460px;
}

.bk-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px 20px;
  margin-bottom: 12px;
}

.bk-title-bar {
  width: 28px;
  height: 3px;
  border-radius: 99px;
  background: #8b5cf6;
  margin-bottom: 5px;
}

.bk-head h1 {
  margin: 0;
  font-size: 28px;
  font-weight: 800;
  line-height: 1.08;
  letter-spacing: -0.025em;
  color: var(--bk-green);
}

.bk-sub {
  margin: 5px 0 0;
  font-size: 13px;
  color: var(--bk-mut);
}

.bk-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding-top: 6px;
}

.bk-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 40px;
  padding: 0 16px;
  border-radius: 10px;
  font: 600 13px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.bk-btn svg {
  width: 16px;
  height: 16px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.6;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.bk-btn--sm {
  height: 32px;
  padding: 0 12px;
  font-size: 12px;
  border-radius: 8px;
}

.bk-btn--outline {
  background: #fff;
  border: 1px solid #d5e0d9;
  color: var(--bk-ink);
}

.bk-btn--outline:hover:not(:disabled) {
  border-color: #9dc2ab;
  background: #f8fbf9;
}

.bk-btn--green-outline {
  background: #fff;
  border: 1px solid #74b28d;
  color: var(--bk-green);
}

.bk-btn--green-outline:hover:not(:disabled) {
  background: #eef7f1;
}

.bk-btn--primary {
  background: var(--bk-green);
  border: 1px solid var(--bk-green);
  color: #fff;
}

.bk-btn--primary:hover:not(:disabled) {
  background: var(--bk-green-dark);
}

.bk-btn--danger {
  background: #b4231a;
  border: 1px solid #b4231a;
  color: #fff;
}

.bk-btn--danger-outline {
  background: #fff;
  border: 1px solid #f0c3bf;
  color: #b4231a;
}

.bk-btn--danger-outline:hover:not(:disabled) {
  background: #fdecea;
}

.bk-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.bk-title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

.bk-pending-badge {
  display: inline-flex;
  align-items: center;
  padding: 4px 11px;
  border-radius: 999px;
  background: #fef3c7;
  color: #92400e;
  font-size: 12px;
  font-weight: 700;
}

.bk-sec-sub {
  margin: 4px 0 0;
  font-size: 12.5px;
  color: var(--bk-mut);
}

/* Toolbar */
.bk-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}

.bk-toolbar-left {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1 1 340px;
  max-width: 440px;
}

.bk-search {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 9px;
  height: 42px;
  padding: 0 13px;
  border-radius: 10px;
  border: 1px solid var(--bk-line);
  background: #fff;
}

.bk-search:focus-within {
  border-color: var(--bk-green);
}

.bk-search svg {
  width: 16px;
  height: 16px;
  flex: none;
  fill: none;
  stroke: #7b8c82;
  stroke-width: 1.8;
  stroke-linecap: round;
}

.bk-search input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: none;
  background: transparent;
  font: 500 13px/1.3 Figtree, Poppins, system-ui, sans-serif;
  color: var(--bk-ink);
}

.bk-clear-q {
  border: 0;
  background: #eef2ef;
  color: #46574d;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  cursor: pointer;
}

.bk-filter-wrap {
  position: relative;
}

.bk-filter-btn {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  border: 1px solid var(--bk-line);
  background: #fff;
  color: var(--bk-ink);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.bk-filter-btn svg {
  width: 18px;
  height: 18px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.8;
  stroke-linecap: round;
}

.bk-filter-btn:hover,
.bk-filter-btn.is-active {
  border-color: var(--bk-green);
  background: #e9f5ed;
  color: var(--bk-green);
}

.bk-filter-popover {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 268px;
  max-width: calc(100vw - 32px);
  box-sizing: border-box;
  background: #fff;
  border: 1px solid var(--bk-line);
  border-radius: 14px;
  box-shadow: 0 16px 36px rgba(16, 40, 28, 0.16);
  padding: 16px;
  z-index: 60;
  display: flex;
  flex-direction: column;
  gap: 11px;
}

.bf-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--bk-ink);
}

.bf-field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  width: 100%;
  min-width: 0;
}

.bf-field label {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--bk-mut);
}

.bf-field select {
  width: 100%;
  max-width: 100%;
  min-width: 0;
  box-sizing: border-box;
  height: 36px;
  padding: 0 10px;
  border-radius: 9px;
  border: 1px solid #d5e0d9;
  background: #fff;
  font: 500 12.5px/1.2 Figtree, Poppins, system-ui, sans-serif;
  color: var(--bk-ink);
  text-overflow: ellipsis;
}

.bf-clear {
  width: 100%;
  box-sizing: border-box;
  margin-top: 2px;
  height: 36px;
  border-radius: 9px;
  border: 1.5px solid var(--bk-green);
  background: #fff;
  color: var(--bk-ink);
  font: 700 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.bf-clear:hover {
  background: #eef7f1;
  color: var(--bk-green);
}

.bk-toolbar-right {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.bk-dates {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 42px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid var(--bk-line);
  background: #fff;
  font-size: 12.5px;
  color: var(--bk-mut);
}

.bk-dates input[type='date'] {
  border: 0;
  outline: none;
  background: transparent;
  font: 500 12.5px/1.2 Figtree, Poppins, system-ui, sans-serif;
  color: var(--bk-ink);
}

.bk-date-reset {
  border: 0;
  background: #eef2ef;
  color: #46574d;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  cursor: pointer;
}

.bk-error {
  margin-bottom: 10px;
  padding: 10px 14px;
  border: 1px solid #f0c3bf;
  border-radius: 10px;
  background: #fdecea;
  color: #8f1a13;
  font-size: 13px;
}

/* Table */
.bk-table-card {
  flex: 1 1 0%;
  min-height: 170px;
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid var(--bk-line);
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 90, 44, 0.04);
}

.bk-table-scroll {
  flex: 1 1 0%;
  min-height: 0;
  overflow: auto;
  scrollbar-width: thin;
  scrollbar-color: #9bb1a3 #eef3ef;
}

.bk-table-scroll::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.bk-table-scroll::-webkit-scrollbar-track {
  background: #eef3ef;
}

.bk-table-scroll::-webkit-scrollbar-thumb {
  background: #9bb1a3;
  border-radius: 99px;
}

.bk-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.bk-table thead th {
  position: sticky;
  top: 0;
  z-index: 2;
  background: #dfeee4;
  color: #175231;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  text-align: left;
  padding: 11px 16px;
  border-bottom: 1px solid #d1e2d7;
  white-space: nowrap;
}

.bk-table tbody td {
  padding: 11px 16px;
  border-bottom: 1px solid #edf2ee;
  vertical-align: middle;
  color: #1f2d25;
}

.bk-row {
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.bk-row:hover {
  background: #f5faf7;
}

.bk-row.is-pending {
  background: #fffbeb;
  box-shadow: inset 4px 0 0 #d97706;
}

.bk-row.is-pending:hover {
  background: #fef6d8;
}

.bk-row:last-child td {
  border-bottom: 0;
}

.bk-client-name {
  font-weight: 700;
  color: var(--bk-green-dark);
}

.col-count {
  font-weight: 700;
  color: #14231a;
}

.bk-when-date {
  font-weight: 700;
  color: #14231a;
  line-height: 1.3;
}

.bk-when-time {
  font-size: 12px;
  color: var(--bk-mut);
  margin-top: 2px;
}

.bk-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
  white-space: nowrap;
}

.bk-pill.is-pending { background: #fef3c7; color: #92400e; }
.bk-pill.is-approved { background: #dcfce7; color: #166534; }
.bk-pill.is-completed { background: #136c3a; color: #fff; }
.bk-pill.is-cancelled { background: #e5e7eb; color: #4b5563; }
.bk-pill.is-rejected { background: #fee2e2; color: #991b1b; }

.bk-reason {
  margin-top: 4px;
  font-size: 11.5px;
  color: var(--bk-mut);
}

.bk-empty {
  text-align: center;
  padding: 44px 16px !important;
  color: var(--bk-mut);
}

/* Footer Pagination */
.bk-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 10px;
  flex: none;
}

.bk-showing {
  font-size: 12.5px;
  color: var(--bk-mut);
}

.bk-showing b {
  color: var(--bk-ink);
  font-weight: 700;
}

.bk-footer-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* ==================== VERIFY CLIENT ID VIEW ==================== */
.verify-card {
  background: #fff;
  border: 1px solid var(--bk-line);
  border-radius: 18px;
  padding: 40px 28px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  box-shadow: 0 2px 10px rgba(15, 90, 44, 0.04);
}

.verify-icon {
  width: 58px;
  height: 58px;
  border-radius: 16px;
  background: #e8f4ec;
  color: var(--bk-green);
  display: grid;
  place-items: center;
  margin-bottom: 16px;
}

.verify-icon svg {
  width: 28px;
  height: 28px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.verify-card h2 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: #14231a;
}

.verify-lead {
  margin: 4px 0 22px;
  font-size: 13px;
  color: var(--bk-mut);
}

.verify-form {
  width: min(500px, 100%);
  text-align: left;
}

.verify-label {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--bk-mut);
  margin-bottom: 6px;
}

.verify-input-row {
  display: flex;
  gap: 10px;
}

.verify-input-row input {
  flex: 1;
  min-width: 0;
  height: 44px;
  padding: 0 14px;
  border-radius: 10px;
  border: 1.5px solid #74b28d;
  font: 700 16px/1.2 Figtree, Poppins, system-ui, sans-serif;
  color: var(--bk-ink);
  outline: none;
}

.verify-input-row input:focus {
  border-color: var(--bk-green);
}

.verify-input-row .bk-btn {
  height: 44px;
  padding: 0 22px;
}

.verify-hint {
  margin-top: 6px;
  font-size: 11.5px;
  color: var(--bk-mut);
}

.verify-divider {
  width: min(500px, 100%);
  border-top: 1px dashed #d5e0d9;
  margin: 22px 0 18px;
}

.verify-qr-area p {
  margin: 0 0 10px;
  font-size: 12.5px;
  color: var(--bk-mut);
}

.verify-alert {
  width: min(640px, 100%);
  margin-top: 20px;
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13px;
  text-align: left;
}

.verify-alert--error {
  background: #fdecea;
  border: 1px solid #f0c3bf;
  color: #8f1a13;
}

.verify-result {
  width: min(680px, 100%);
  margin-top: 24px;
  padding: 20px;
  border-radius: 14px;
  border: 1px solid #cde2d4;
  background: #f6fbf8;
  text-align: left;
  display: grid;
  gap: 16px;
}

.verify-client-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.verify-client-name {
  font-size: 17px;
  font-weight: 800;
  color: var(--bk-green);
}

.verify-client-meta {
  font-size: 12.5px;
  color: var(--bk-mut);
}

.verify-sub-lbl {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--bk-mut);
  margin-bottom: 6px;
}

.verify-animal-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.verify-chip {
  padding: 4px 10px;
  border-radius: 999px;
  background: #fff;
  border: 1px solid #d5e0d9;
  font-size: 12px;
  font-weight: 600;
  color: var(--bk-green-dark);
}

.verify-booking-list {
  display: grid;
  gap: 8px;
}

.verify-booking-item {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid var(--bk-line);
}

.verify-booking-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13.5px;
}

.verify-booking-meta {
  font-size: 12px;
  color: var(--bk-mut);
  margin-top: 2px;
}

.verify-booking-actions {
  display: flex;
  gap: 6px;
}

.verify-empty-bookings {
  font-size: 12.5px;
  color: var(--bk-mut);
}

/* ==================== MODALS ==================== */
.bk-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2300;
  background: rgba(16, 40, 28, 0.36);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.bk-modal {
  width: min(560px, 100%);
  max-height: 90vh;
  background: #fff;
  border-radius: 18px;
  box-shadow: 0 22px 54px rgba(16, 40, 28, 0.24);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.bk-modal--schedule {
  width: min(620px, 100%);
}

.bk-modal--qr {
  width: min(460px, 100%);
}

.bm-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 20px 24px 12px;
}

.bm-head h3 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: var(--bk-green);
  line-height: 1.2;
}

.bm-head p {
  margin: 4px 0 0;
  font-size: 12px;
  color: var(--bk-mut);
  line-height: 1.4;
}

.bm-close {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 0;
  background: transparent;
  color: var(--bk-mut);
  font-size: 22px;
  line-height: 1;
  cursor: pointer;
  flex: none;
}

.bm-close:hover {
  background: #eef5f0;
  color: var(--bk-ink);
}

.bm-body {
  padding: 6px 24px 16px;
  overflow-y: auto;
  flex: 1 1 auto;
  min-height: 0;
}

.bm-form {
  display: grid;
  gap: 12px;
}

.bm-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.bm-field label {
  font-size: 12.5px;
  font-weight: 700;
  color: #14231a;
}

.bm-field label span {
  color: #b4231a;
}

.bm-field select,
.bm-field input[type='date'],
.bm-field textarea {
  width: 100%;
  border: 1px solid #d5e0d9;
  border-radius: 12px;
  padding: 9px 12px;
  background: #fff;
  font: 500 13px/1.3 Figtree, Poppins, system-ui, sans-serif;
  color: var(--bk-ink);
}

.bm-field select,
.bm-field input[type='date'] {
  height: 42px;
}

.bm-field select:focus,
.bm-field input[type='date']:focus,
.bm-field textarea:focus {
  outline: none;
  border-color: var(--bk-green);
}

.bm-helper {
  font-size: 11.5px;
  color: var(--bk-mut);
}

.nb-animals-empty {
  height: 42px;
  padding: 0 12px;
  border: 1px solid #d5e0d9;
  border-radius: 12px;
  display: flex;
  align-items: center;
  font-size: 13px;
  color: var(--bk-mut);
  background: #fafcfb;
}

.nb-animals-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 10px 12px;
  border: 1px solid #d5e0d9;
  border-radius: 12px;
}

.nb-animal-opt {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 999px;
  border: 1px solid #d5e0d9;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.nb-animal-opt.selected {
  background: #e8f4ec;
  border-color: var(--bk-green);
  color: var(--bk-green);
}

.nb-locked-hint {
  font-size: 12px;
  color: #92400e;
  margin-top: 2px;
}

.nb-locked-hint button {
  border: 0;
  background: none;
  padding: 0;
  margin-left: 4px;
  color: var(--bk-green);
  font-weight: 700;
  text-decoration: underline;
  cursor: pointer;
}

.bm-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 14px;
}

.bm-grid label,
.bm-note label,
.bm-animals label {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--bk-mut);
  margin-bottom: 3px;
}

.bm-grid > div > div {
  font-size: 13.5px;
  font-weight: 600;
}

.bm-note {
  padding: 10px 12px;
  border-radius: 10px;
  background: #f5f9f6;
  margin-bottom: 12px;
}

.bm-note.is-danger {
  background: #fdecea;
  color: #8f1a13;
}

.bm-note p {
  margin: 0;
  font-size: 13px;
}

.bm-animal-list {
  display: grid;
  gap: 8px;
}

.bm-animal-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid var(--bk-line);
}

.bm-animal-row small {
  display: block;
  color: var(--bk-mut);
  font-size: 11.5px;
}

.bm-cat {
  padding: 3px 9px;
  border-radius: 999px;
  background: #eef2ef;
  font-size: 11px;
  font-weight: 600;
  color: #46574d;
}

.bm-animal-empty {
  font-size: 12.5px;
  color: var(--bk-mut);
}

.bm-reason-box {
  margin-top: 14px;
  padding: 12px;
  border-radius: 12px;
  border: 1px solid #f0c3bf;
  background: #fff8f8;
  display: grid;
  gap: 8px;
}

.bm-reason-box label {
  font-size: 12px;
  font-weight: 700;
  color: #8f1a13;
}

.bm-reason-box input {
  height: 36px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid #e5b8b4;
}

.bm-reason-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.bm-footer {
  padding: 14px 24px 18px;
  border-top: 1px solid #edf2ee;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
}

.bm-footer--between {
  justify-content: space-between;
}

.bm-footer-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* ==================== MANAGE SCHEDULE ==================== */
.ms-date-nav {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 24px 12px;
}

.ms-day-btn {
  width: 36px;
  height: 38px;
  border-radius: 10px;
  border: 1px solid #d5e0d9;
  background: #fff;
  color: var(--bk-ink);
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
}

.ms-day-btn:hover {
  border-color: var(--bk-green);
  color: var(--bk-green);
}

.ms-date-nav input {
  flex: 1;
  height: 38px;
  padding: 0 14px;
  border-radius: 10px;
  border: 1px solid #d5e0d9;
  font: 700 13.5px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--bk-ink);
  text-align: center;
}

.ms-summary {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px 10px;
  font-size: 12.5px;
  color: var(--bk-mut);
}

.ms-summary b {
  color: var(--bk-ink);
}

.ms-toggle-all {
  border: 0;
  background: none;
  padding: 0;
  color: var(--bk-green);
  font: 700 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.ms-body {
  padding: 4px 24px 16px;
  overflow-y: auto;
  flex: 1 1 auto;
  min-height: 0;
}

.ms-loading {
  text-align: center;
  padding: 32px;
  color: var(--bk-mut);
}

.ms-group-lbl {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.05em;
  color: var(--bk-mut);
  margin: 6px 0 8px;
}

.ms-slot-list {
  display: grid;
  gap: 8px;
}

.ms-slot-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid #dfe7e2;
  background: #f8faf9;
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.ms-slot-card.is-open {
  background: #fff;
  border-color: #74b28d;
}

.ms-slot-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: #fef3c7;
  color: #b45309;
  display: grid;
  place-items: center;
  flex: none;
}

.ms-slot-icon.is-open {
  background: #e8f4ec;
  color: var(--bk-green);
}

.ms-slot-icon svg {
  width: 17px;
  height: 17px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.ms-slot-info {
  flex: 1;
  min-width: 0;
}

.ms-slot-info strong {
  display: block;
  font-size: 14px;
  font-weight: 800;
  color: #7c8b82;
}

.ms-slot-card.is-open .ms-slot-info strong {
  color: #14231a;
}

.ms-slot-info span {
  display: block;
  font-size: 11.5px;
  color: var(--bk-mut);
  margin-top: 2px;
}

.ms-slot-ctrl {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 700;
  color: var(--bk-mut);
}

.ms-slot-card.is-open .ms-slot-ctrl {
  color: var(--bk-green);
}

.ms-switch {
  position: relative;
  width: 44px;
  height: 24px;
  border-radius: 999px;
  border: 0;
  padding: 0;
  background: #cdd9d1;
  cursor: pointer;
  transition: background-color 0.16s ease;
}

.ms-switch.is-on {
  background: var(--bk-green);
}

.ms-switch i {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.22);
  transition: transform 0.16s ease;
}

.ms-switch.is-on i {
  transform: translateX(20px);
}

.ms-lunch {
  margin: 12px 0;
  padding: 11px 14px;
  border-radius: 12px;
  border: 1px dashed #cdd9d1;
  text-align: center;
  font-size: 12px;
  font-weight: 700;
  color: #46574d;
}

/* QR */
.qr-video {
  width: 100%;
  border-radius: 12px;
  background: #10281c;
  min-height: 220px;
}

.qr-err {
  margin: 10px 0 0;
  font-size: 12.5px;
  color: #8f1a13;
}

/* ==================== CLIENT BOOKING DETAIL VIEW ==================== */
.bd-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px 20px;
  margin-bottom: 18px;
}

.bd-title-wrap {
  display: flex;
  align-items: center;
  gap: 14px;
}

.bd-avatar {
  width: 50px;
  height: 50px;
  border-radius: 14px;
  background: #e1ebe4;
  color: #3f3d56;
  display: grid;
  place-items: center;
  flex: none;
}

.bd-avatar svg {
  width: 26px;
  height: 26px;
  fill: currentColor;
}

.bd-name-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.bd-name-row h1 {
  margin: 0;
  font-size: 30px;
  font-weight: 800;
  line-height: 1.1;
  color: var(--bk-green);
}

.bd-summary-card {
  background: #e3ece6;
  border: 1px solid #d5e2d9;
  border-radius: 16px;
  padding: 20px 24px;
  margin-bottom: 20px;
}

.bd-summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px 24px;
}

.bd-stat label {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: #5c6f63;
  margin-bottom: 3px;
}

.bd-stat strong {
  display: block;
  font-size: 14.5px;
  font-weight: 800;
  color: #14231a;
  line-height: 1.3;
}

.bd-extra-notes {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px solid #d1dfd6;
}

.bd-note-chip {
  padding: 6px 12px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.72);
  font-size: 12.5px;
  color: #1f2d25;
}

.bd-note-chip.is-danger {
  background: #fdecea;
  color: #8f1a13;
}

.bd-animals-sec {
  display: grid;
  gap: 14px;
}

.bd-animals-head h2 {
  margin: 0;
  font-size: 19px;
  font-weight: 800;
  color: var(--bk-green);
}

.bd-animals-head p {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--bk-mut);
}

.bd-group-card {
  background: #e3ece6;
  border: 1px solid #d5e2d9;
  border-radius: 16px;
  padding: 16px 18px;
}

.bd-group-top {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.bd-group-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #fff;
  color: #3f3d56;
  display: grid;
  place-items: center;
  box-shadow: 0 1px 4px rgba(15, 90, 44, 0.06);
}

.bd-group-icon.is-livestock {
  color: #b45309;
}

.bd-group-icon svg {
  width: 20px;
  height: 20px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.bd-group-top h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  color: var(--bk-green);
  line-height: 1.15;
}

.bd-group-top span {
  font-size: 12px;
  color: var(--bk-mut);
}

.bd-animal-cols,
.bd-animal-row {
  display: grid;
  grid-template-columns: 1.3fr 1.35fr 0.7fr 0.7fr 0.9fr 1.15fr 1fr;
  align-items: center;
  gap: 10px;
  padding-left: 16px;
  padding-right: 16px;
}

.bd-animal-cols {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: #46574d;
  padding-bottom: 8px;
}

.bd-animal-rows {
  display: grid;
  gap: 8px;
}

.bd-animal-row {
  background: #f5f9f6;
  border: 1px solid #d9e5dd;
  border-radius: 12px;
  padding-top: 12px;
  padding-bottom: 12px;
  font-size: 13px;
  color: #1f2d25;
}

.bd-animal-row.is-clickable {
  cursor: pointer;
  transition: background-color 0.12s ease, border-color 0.12s ease;
}

.bd-animal-row.is-clickable:hover,
.bd-animal-row.is-clickable:focus-visible {
  background: #eef7f1;
  border-color: #74b28d;
  outline: none;
}

.bd-animal-name {
  display: flex;
  align-items: center;
  gap: 10px;
}

.bd-animal-name i {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #dfeee4;
  color: var(--bk-green);
  font-style: normal;
  font-weight: 800;
  font-size: 12px;
  display: grid;
  place-items: center;
  flex: none;
}

.bd-animal-name strong {
  color: #14231a;
  font-weight: 800;
}

.bd-animal-empty {
  background: #f5f9f6;
  border: 1px solid #d9e5dd;
  border-radius: 12px;
  padding: 18px 16px;
  text-align: center;
  font-size: 13px;
  color: var(--bk-mut);
}

/* ==================== REJECT / APPROVED MODALS ==================== */
.bk-modal--decision {
  width: min(440px, 100%);
  padding: 28px 26px 24px;
  text-align: center;
  align-items: center;
}

.bk-modal--confirmed {
  width: min(420px, 100%);
  padding: 30px 26px 24px;
  text-align: center;
  align-items: center;
}

.dec-icon {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 20px;
  font-weight: 800;
  margin-bottom: 14px;
}

.dec-icon.is-danger {
  background: #fdecea;
  color: #b4231a;
}

.dec-icon.is-success {
  background: #dcfce7;
  color: #166534;
}

.dec-title {
  margin: 0;
  font-size: 21px;
  font-weight: 800;
  line-height: 1.2;
}

.dec-title.is-danger {
  color: #991b1b;
}

.dec-title.is-success {
  color: var(--bk-green);
}

.dec-sub {
  margin: 6px 0 16px;
  font-size: 12.5px;
  color: var(--bk-mut);
  line-height: 1.4;
}

.dec-summary {
  width: 100%;
  background: #fdf2f2;
  border: 1px solid #f7d4d4;
  border-radius: 12px;
  padding: 12px 14px;
  text-align: left;
  margin-bottom: 16px;
}

.dec-summary strong {
  display: block;
  font-size: 13.5px;
  font-weight: 800;
  color: #14231a;
}

.dec-summary span {
  display: block;
  font-size: 11.5px;
  color: var(--bk-mut);
  margin-top: 2px;
}

.dec-reason-sec {
  width: 100%;
  text-align: left;
  margin-bottom: 18px;
}

.dec-reason-sec label {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--bk-mut);
  margin-bottom: 8px;
}

.dec-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.dec-pill {
  height: 32px;
  padding: 0 13px;
  border-radius: 999px;
  border: 1px solid #d5e0d9;
  background: #fff;
  color: var(--bk-ink);
  font: 600 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.dec-pill:hover {
  border-color: #b4231a;
}

.dec-pill.active {
  background: #fdecea;
  border-color: #b4231a;
  color: #991b1b;
}

.dec-custom-input {
  width: 100%;
  margin-top: 10px;
  height: 38px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid #d5e0d9;
  font: 500 13px/1.2 Figtree, Poppins, system-ui, sans-serif;
}

.dec-footer {
  width: 100%;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.dec-ok-btn {
  width: 100%;
  height: 42px;
}

@media (max-width: 1100px), (max-height: 520px) {
  .bookings-page.is-list-view {
    height: auto;
    min-height: 0;
  }

  .bk-table-card {
    flex: none;
    max-height: 480px;
  }
}

@media (max-width: 900px) {
  .bd-summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .bd-animal-cols {
    display: none;
  }

  .bd-animal-row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 12px;
  }
}

@media (max-width: 720px) {
  .bk-head h1,
  .bd-name-row h1 {
    font-size: 26px;
  }

  .bd-summary-grid {
    grid-template-columns: 1fr;
  }

  .bm-grid {
    grid-template-columns: 1fr;
  }

  .verify-input-row {
    flex-direction: column;
  }
}
</style>