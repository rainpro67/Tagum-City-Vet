<template>
  <div class="ev-page">
    <section v-if="!selectedEvent">
      <div class="ev-head">
        <div>
          <div class="ev-accent" />
          <h1 class="ev-title">Events</h1>
          <p class="ev-sub">
            Click an event to open it. New events stay hidden from clients until
            you press Start.
          </p>
        </div>

        <div class="ev-head-actions no-print">
          <q-btn
            v-if="authStore.can('events.verify')"
            unelevated
            no-caps
            class="ev-btn ev-btn--outline"
            icon="badge"
            label="Check Client ID"
            @click="router.push({ name: 'events-verify' })"
          />
          <q-btn
            v-if="authStore.can('events.create')"
            unelevated
            no-caps
            class="ev-btn ev-btn--solid"
            icon="add"
            label="New Event"
            @click="openCreate"
          />
        </div>
      </div>

      <h2 class="ev-h2">Search Events</h2>
      <div class="ev-toolbar no-print">
        <q-input
          v-model="search"
          outlined
          dense
          class="ev-search"
          placeholder="Search name, type, place, vet, status, date..."
        />

        <q-btn
          unelevated
          no-caps
          class="ev-btn ev-btn--outline ev-filter-btn"
          icon="filter_list"
          label="Filter"
        >
          <q-badge v-if="activeFilters" floating color="primary">
            {{ activeFilters }}
          </q-badge>
          <q-menu class="ev-filter-menu" anchor="bottom right" self="top right">
            <div class="ev-filter-panel">
              <div class="ev-filter-label">Status</div>
              <q-btn-toggle
                v-model="statusFilter"
                dense
                no-caps
                unelevated
                toggle-color="primary"
                :options="statusOptions"
              />
              <div class="ev-filter-label">Event type</div>
              <q-select
                v-model="typeFilter"
                outlined
                dense
                use-input
                emit-value
                map-options
                :options="typeOptions"
              />
              <div class="ev-filter-label">Slots</div>
              <q-select
                v-model="slotFilter"
                outlined
                dense
                use-input
                emit-value
                map-options
                :options="slotOptions"
              />
              <div class="ev-filter-label">Veterinarian</div>
              <q-select
                v-model="veterinarianFilter"
                outlined
                dense
                use-input
                emit-value
                map-options
                :options="veterinarianOptions"
              />
              <q-btn
                flat
                dense
                no-caps
                color="primary"
                label="Clear filters"
                class="q-mt-sm"
                @click="clearFilters"
              />
            </div>
          </q-menu>
        </q-btn>

        <span class="ev-range-label">From</span>
        <q-input
          v-model="dateFrom"
          outlined
          dense
          type="date"
          class="ev-date"
        />
        <span class="ev-range-label ev-range-label--to">to</span>
        <q-input v-model="dateTo" outlined dense type="date" class="ev-date" />
      </div>

      <SkeletonCards v-if="loading" :count="3" height="90px" />
      <ErrorState v-else-if="error" :message="error" @retry="loadEvents" />

      <div v-else class="ev-table-wrap">
        <DataTable
          :rows="filteredEvents"
          :columns="eventColumns"
          row-key="id"
          class="ev-table"
          empty-title="No events found"
          empty-message="Try adjusting your search or clearing active filters."
          @row-click="(_, row) => openEvent(row)"
        >
          <template #body-cell-name="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row, true)">
              <span class="ev-name">{{ slotProps.row.name }}</span>
            </q-td>
          </template>

          <template #body-cell-type="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              <span class="ev-type-pill">{{ slotProps.row.type }}</span>
            </q-td>
          </template>

          <template #body-cell-date="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              <div>{{ shortDate(slotProps.row.date) }}</div>
              <div>
                {{ formatTime(slotProps.row.startTime) }} -
                {{ formatTime(slotProps.row.endTime) }}
              </div>
            </q-td>
          </template>

          <template #body-cell-location="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              {{ slotProps.row.location }}
            </q-td>
          </template>

          <template #body-cell-registrations="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              <template v-if="slotProps.row.status !== 'Pending'">
                <div class="ev-strong">
                  {{ registrationCount(slotProps.row) }} /
                  {{ slotProps.row.maxRegistrants }}
                </div>
                <span v-if="pendingCount(slotProps.row)" class="ev-pending-tag">
                  {{ pendingCount(slotProps.row) }} pending
                </span>
              </template>
              <template v-else>—</template>
            </q-td>
          </template>

          <template #body-cell-veterinarian="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              {{ slotProps.row.veterinarian || '—' }}
            </q-td>
          </template>

          <template #body-cell-lotNo="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              <template v-if="slotProps.row.lotNo">
                <div>{{ slotProps.row.lotNo }}</div>
                <div class="ev-medicine">{{ slotProps.row.medicine }}</div>
              </template>
              <template v-else>—</template>
            </q-td>
          </template>

          <template #body-cell-status="slotProps">
            <q-td :props="slotProps" :class="cellClass(slotProps.row)">
              <StatusPill :status="slotProps.row.status" />
            </q-td>
          </template>
        </DataTable>
      </div>
    </section>

    <section v-else-if="selectedRegistration" class="ev-detail">
      <div class="ev-detail-head ev-client-head">
        <div class="ev-client-identity">
          <div class="ev-client-avatar">
            <q-icon name="person" size="30px" />
          </div>
          <div class="ev-client-heading">
            <div class="ev-client-name-row">
              <h1 class="ev-title">{{ selectedRegistration.clientName }}</h1>
              <StatusPill :status="selectedRegistration.status" />
            </div>
            <p class="ev-sub">
              {{ selectedEvent.name }} · {{ selectedRegistration.clientId }}
            </p>
          </div>
        </div>
        <div class="ev-head-actions">
          <q-btn
            outline
            no-caps
            color="primary"
            icon="arrow_back"
            label="Back to event"
            @click="closeRegistration"
          />
          <q-btn
            v-if="canRejectRegistration"
            outline
            no-caps
            color="negative"
            icon="close"
            label="Reject"
            @click="openRejection('registration')"
          />
          <q-btn
            v-if="canApproveRegistration"
            unelevated
            no-caps
            color="positive"
            icon="check"
            label="Approve"
            @click="approveRegistration"
          />
          <q-btn
            v-if="canCompleteRegistration"
            unelevated
            no-caps
            color="positive"
            icon="task_alt"
            label="Mark as completed"
            @click="confirmCompleteRegistration = true"
          />
        </div>
      </div>

      <div class="ev-info-grid ev-client-summary">
        <div class="ev-info-card">
          <span>Client ID</span>
          <strong>{{ selectedRegistration.clientId }}</strong>
        </div>
        <div class="ev-info-card">
          <span>Full name</span>
          <strong>{{ selectedRegistration.clientName }}</strong>
        </div>
        <div class="ev-info-card">
          <span>Contact no.</span>
          <strong>{{ selectedRegistration.contact || '—' }}</strong>
        </div>
        <div class="ev-info-card">
          <span>Date registered</span>
          <strong>{{ shortDate(selectedRegistration.registeredAt) }}</strong>
        </div>
        <div class="ev-info-card">
          <span>Address</span>
          <strong>{{ selectedRegistration.address || '—' }}</strong>
        </div>
        <div class="ev-info-card">
          <span>Animals in this event</span>
          <strong>{{ selectedRegistration.animals?.length || 0 }}</strong>
        </div>
      </div>

      <div
        class="ev-registration-note"
        :class="{
          'ev-registration-note--pending':
            selectedRegistration.status === 'Pending',
          'ev-registration-note--good':
            selectedRegistration.status === 'Approved' ||
            selectedRegistration.status === 'Completed',
          'ev-registration-note--bad':
            selectedRegistration.status === 'Rejected' ||
            selectedRegistration.status === 'Cancelled'
        }"
      >
        <strong>{{ registrationNote.title }}</strong>
        <span>{{ registrationNote.message }}</span>
      </div>

      <div class="ev-animal-section-heading">
        <h2>Animals registered in this event</h2>
        <p>Click an animal to see its records.</p>
      </div>
      <div class="ev-animal-groups">
        <section
          v-for="group in animalGroups"
          :key="group.key"
          class="ev-animal-group"
        >
          <div class="ev-section-head">
            <div class="ev-animal-group-title">
              <span class="ev-animal-group-icon">
                <q-icon
                  :name="group.key === 'pet' ? 'pets' : 'agriculture'"
                  size="20px"
                />
              </span>
              <div>
                <h2>{{ group.label }}</h2>
                <p>{{ group.animals.length }} animal(s)</p>
              </div>
            </div>
          </div>

          <div v-if="group.animals.length" class="ev-animal-table">
            <div class="ev-animal-row ev-animal-row--head">
              <span>Animal</span>
              <span>Species · Breed</span>
              <span>Sex</span>
              <span>Age</span>
              <span>Tag no.</span>
              <span>Status</span>
            </div>
            <div
              v-for="animal in group.animals"
              :key="animal.id"
              class="ev-animal-row"
            >
              <button
                class="ev-animal-identity"
                type="button"
                @click="openAnimal(animal)"
              >
                <span class="ev-animal-avatar">
                  {{
                    animal.name?.charAt(0) || animal.species?.charAt(0) || '?'
                  }}
                </span>
                <strong>{{ animal.name || animal.species }}</strong>
              </button>
              <span>{{ animal.species }} · {{ animal.breed || '—' }}</span>
              <span>{{ animal.sex || '—' }}</span>
              <span>{{ animalAge(animal) }}</span>
              <span>{{ animal.id }}</span>
              <span class="ev-animal-status">
                <StatusPill :status="animal.status" />
                <q-btn
                  v-if="canCompleteAnimal(animal)"
                  dense
                  unelevated
                  no-caps
                  color="positive"
                  label="Mark completed"
                  :loading="saving"
                  @click="completeAnimal(animal)"
                />
              </span>
            </div>
          </div>
          <div v-else class="ev-empty-inline">
            No {{ group.label.toLowerCase() }} registered for this event.
          </div>
        </section>
      </div>
    </section>

    <section v-else class="ev-detail">
      <div class="ev-event-heading">
        <div class="ev-event-title">
          <div class="ev-event-icon">
            <q-icon name="event_available" size="30px" />
          </div>
          <div>
            <h1 class="ev-title">{{ selectedEvent.name }}</h1>
            <p class="ev-sub">Event information · {{ selectedEvent.type }}</p>
          </div>
        </div>
        <q-btn
          outline
          no-caps
          color="primary"
          icon="arrow_back"
          label="Back to Events"
          @click="backToEvents"
        />
      </div>

      <div class="ev-info-grid ev-event-summary">
        <div class="ev-event-summary-column">
          <div class="ev-info-card">
            <span>Event type</span>
            <strong>{{ selectedEvent.type }}</strong>
          </div>
          <div class="ev-info-card">
            <span>Status</span>
            <StatusPill :status="selectedEvent.status" />
          </div>
          <div class="ev-info-card">
            <span>Medicine lot no.</span>
            <strong>
              {{ selectedEvent.lotNo || '—' }}
              <small v-if="selectedEvent.lotType">
                ({{ selectedEvent.lotType }})
              </small>
            </strong>
          </div>
        </div>
        <div class="ev-event-summary-column">
          <div class="ev-info-card">
            <span>Schedule</span>
            <strong>
              {{ shortDate(selectedEvent.date) }} ·
              {{ formatTime(selectedEvent.startTime) }} –
              {{ formatTime(selectedEvent.endTime) }}
            </strong>
          </div>
          <div class="ev-info-card">
            <span>Veterinarian</span>
            <strong>{{ selectedEvent.veterinarian || '—' }}</strong>
          </div>
        </div>
        <div class="ev-event-summary-column">
          <div class="ev-info-card">
            <span>Location</span>
            <strong>{{ selectedEvent.location }}</strong>
          </div>
          <div class="ev-info-card">
            <span>Medicine</span>
            <strong>{{ selectedEvent.medicine || '—' }}</strong>
          </div>
        </div>
      </div>

      <q-banner
        rounded
        class="ev-workflow-note"
        :class="{
          'ev-workflow-note--live': selectedEvent.status === 'Published',
          'ev-workflow-note--done': selectedEvent.status === 'Completed'
        }"
      >
        <div class="ev-workflow-content">
          <q-icon
            :name="
              selectedEvent.status === 'Pending'
                ? 'info'
                : selectedEvent.status === 'Published'
                  ? 'lock_open'
                  : 'task_alt'
            "
            size="22px"
          />
          <div>
            <strong v-if="selectedEvent.status === 'Pending'">
              What to do next:
            </strong>
            <strong v-else-if="selectedEvent.status === 'Published'">
              This event is live.
            </strong>
            <strong v-else>This event is finished.</strong>
            <span v-if="selectedEvent.status === 'Pending'">
              Check the details. Edit anything that is wrong, then Start so
              clients can register.
            </span>
            <span v-else-if="selectedEvent.status === 'Published'">
              Edit and Delete are locked because clients can already see this
              event. Review registrants below, then end it when the event is
              over.
            </span>
            <span v-else>
              It is kept as a record, so it cannot be edited or deleted.
            </span>
          </div>
        </div>
        <template #action>
          <div class="ev-workflow-actions">
            <template v-if="selectedEvent.status === 'Pending'">
              <q-btn
                v-if="authStore.can('events.create')"
                outline
                no-caps
                color="primary"
                icon="edit"
                label="Edit"
                @click="openEdit(selectedEvent)"
              />
              <q-btn
                v-if="authStore.can('events.manage')"
                outline
                no-caps
                color="negative"
                icon="delete"
                label="Delete"
                @click="confirmDeleteOpen = true"
              />
              <q-btn
                v-if="authStore.can('events.manage')"
                unelevated
                no-caps
                color="primary"
                icon="play_arrow"
                label="Start"
                @click="confirmStartOpen = true"
              />
            </template>
            <template v-else>
              <q-btn
                v-if="authStore.can('events.manage')"
                outline
                no-caps
                color="negative"
                icon="lock"
                label="Delete"
                disable
              />
              <q-btn
                v-if="authStore.can('events.create')"
                outline
                no-caps
                color="primary"
                icon="lock"
                label="Edit"
                disable
              />
              <q-btn
                v-if="
                  authStore.can('events.manage') &&
                  selectedEvent.status === 'Published'
                "
                unelevated
                no-caps
                color="negative"
                icon="stop"
                label="End event"
                @click="confirmEndOpen = true"
              />
            </template>
          </div>
        </template>
      </q-banner>

      <section class="ev-registrations">
        <div class="ev-section-head">
          <div class="ev-registration-heading">
            <h2>Registered Persons</h2>
            <div v-if="selectedEvent.status !== 'Pending'" class="ev-reg-stats">
              <span class="ev-reg-stat">
                {{ registrationCount(selectedEvent) }} /
                {{ selectedEvent.maxRegistrants }} slots taken
              </span>
              <span
                v-if="pendingCount(selectedEvent)"
                class="ev-reg-stat ev-reg-stat--pending"
              >
                {{ pendingCount(selectedEvent) }} waiting for your decision
              </span>
            </div>
          </div>
        </div>

        <div v-if="selectedEvent.status === 'Pending'" class="ev-locked-state">
          <q-icon name="lock" size="38px" color="grey-6" />
          <h3>Registration is not open yet</h3>
          <p>
            Press Start to publish this event. People who register will show up
            here.
          </p>
        </div>
        <template v-else>
          <div class="ev-registration-toolbar no-print">
            <q-input
              v-model="registrationSearch"
              outlined
              dense
              class="ev-registration-search"
              placeholder="Search client, animal, ID, address..."
            />
            <q-select
              v-model="registrationStatusFilter"
              outlined
              dense
              emit-value
              map-options
              :options="registrationStatusOptions"
              class="ev-registration-filter"
            />
            <q-select
              v-model="registrationAnimalFilter"
              outlined
              dense
              emit-value
              map-options
              clearable
              :options="animalCategoryOptions"
              class="ev-registration-filter"
            />
          </div>

          <DataTable
            :rows="filteredRegistrations"
            :columns="registrationColumns"
            row-key="id"
            :pagination="{ rowsPerPage: 0 }"
            :row-class="registrationRowClass"
            hide-bottom
            class="ev-registration-table"
            empty-title="No one matches your search or filter"
            empty-message="Clear the filters or try another search."
            @row-click="(_, row) => openRegistration(row)"
          >
            <template #body-cell-clientName="slotProps">
              <q-td :props="slotProps">
                <strong>{{ slotProps.row.clientName }}</strong>
              </q-td>
            </template>
            <template #body-cell-status="slotProps">
              <q-td :props="slotProps">
                <StatusPill :status="slotProps.row.status" />
              </q-td>
            </template>
            <template #body-cell-registeredAt="slotProps">
              <q-td :props="slotProps">
                {{ shortDate(slotProps.row.registeredAt) }}
              </q-td>
            </template>
            <template #body-cell-action="slotProps">
              <q-td :props="slotProps">
                <q-btn
                  outline
                  dense
                  no-caps
                  color="primary"
                  :label="
                    slotProps.row.status === 'Pending' ? 'Review' : 'View'
                  "
                  @click.stop="openRegistration(slotProps.row)"
                />
              </q-td>
            </template>
          </DataTable>
        </template>
      </section>
    </section>

    <EventFormModal
      v-model="formOpen"
      :event-item="editingEvent"
      :saving="saving"
      @submit="handleSaveEvent"
    />

    <AnimalDetailModal
      :animal="selectedAnimal"
      :client="animalProfileClient"
      :review-mode="true"
      :can-respond="canRespondToAnimal"
      :can-complete="canCompleteSelectedAnimal"
      :saving="saving"
      :service="selectedEvent?.type"
      :medicine="selectedEvent?.medicine"
      :lot-no="selectedEvent?.lotNo"
      @close="selectedAnimalId = null"
      @approve="openAnimalApproval"
      @reject="openRejection('animal')"
      @complete="completeAnimal(selectedAnimal)"
    />

    <q-dialog
      :model-value="Boolean(animalApprovalTarget)"
      persistent
      @update:model-value="value => !value && (animalApprovalTarget = null)"
    >
      <q-card class="ev-approval-card">
        <q-card-section>
          <div class="text-h6 text-weight-bold">Approve animal?</div>
          <p class="text-body2 text-grey-7 q-mb-none">
            Approve {{ animalApprovalTarget?.name }} for
            {{ selectedEvent?.name }}?
          </p>
          <div class="ev-approval-medicine q-mt-md">
            <div>
              <span>Medicine</span>
              <strong>{{ selectedEvent?.medicine || 'Not specified' }}</strong>
            </div>
            <div>
              <span>Lot no.</span>
              <strong>{{ selectedEvent?.lotNo || 'Not specified' }}</strong>
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn
            flat
            no-caps
            color="grey-7"
            label="Cancel"
            :disable="saving"
            @click="animalApprovalTarget = null"
          />
          <q-btn
            unelevated
            no-caps
            color="positive"
            label="Yes, approve"
            :loading="saving"
            @click="approveAnimal"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog
      :model-value="Boolean(rejectionTarget)"
      persistent
      @update:model-value="value => !value && closeRejection()"
    >
      <q-card class="ev-reject-card">
        <q-card-section>
          <div class="text-h6 text-negative text-weight-bold">
            Reject
            {{
              rejectionTarget?.kind === 'animal'
                ? rejectionTarget.animalName
                : selectedRegistration?.clientName || 'client'
            }}?
          </div>
          <p class="text-body2 text-grey-7 q-mb-sm">
            Choose a reason for rejecting
            {{
              rejectionTarget?.kind === 'animal'
                ? 'this animal'
                : 'this client registration'
            }}.
          </p>
          <div class="ev-reason-options">
            <q-btn
              v-for="option in rejectionReasons"
              :key="option.value"
              no-caps
              :outline="rejectionReason !== option.value"
              :unelevated="rejectionReason === option.value"
              :color="rejectionReason === option.value ? 'negative' : 'grey-7'"
              :label="option.label"
              @click="rejectionReason = option.value"
            />
          </div>
          <q-input
            v-if="rejectionReason === 'Other'"
            v-model="otherRejectionReason"
            outlined
            dense
            type="textarea"
            maxlength="200"
            label="Write the reason"
            class="q-mt-sm"
          />
          <q-banner
            v-if="rejectionError"
            dense
            rounded
            class="bg-red-1 text-negative q-mt-sm"
          >
            {{ rejectionError }}
          </q-banner>
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn
            flat
            no-caps
            color="grey-7"
            label="Cancel"
            :disable="saving"
            @click="closeRejection"
          />
          <q-btn
            unelevated
            no-caps
            color="negative"
            label="Reject"
            :loading="saving"
            :disable="!resolvedRejectionReason"
            @click="submitRejection"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog :model-value="Boolean(completionSummary)" persistent>
      <q-card class="ev-completion-card">
        <q-card-section class="text-center q-pt-lg">
          <q-icon name="check_circle" size="52px" color="positive" />
          <div class="text-h5 text-weight-bold q-mt-sm">Completed</div>
          <p class="text-body2 text-grey-7 q-mt-sm q-mb-none">
            {{ completionSummary?.animalNames.join(', ') }}
            · added to the {{ completionSummary?.reportLabel }} Report.
            <br />
            {{ completionSummary?.medicine }} lot no.
            <strong>{{ completionSummary?.lotNo }}</strong>
          </p>
        </q-card-section>
        <q-card-actions class="q-pa-md">
          <q-btn
            flat
            no-caps
            color="grey-7"
            class="col"
            label="OK"
            @click="closeCompletion"
          />
          <q-btn
            v-if="
              completionSummary?.reportPermission &&
              authStore.can(completionSummary.reportPermission)
            "
            unelevated
            no-caps
            color="primary"
            class="col"
            label="View report"
            @click="viewCompletionReport"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <ConfirmDialog
      v-model="confirmStartOpen"
      title="Start this event?"
      :message="`Clients will be able to see ${selectedEvent?.name || 'this event'} and register. After this, you can no longer edit or delete it.`"
      confirm-label="Yes, start it"
      :loading="saving"
      @confirm="transitionStatus(selectedEvent, 'Published')"
    />

    <ConfirmDialog
      v-model="confirmEndOpen"
      title="End this event?"
      :message="endEventMessage"
      confirm-label="Yes, end it"
      cancel-label="No, go back"
      icon="event_busy"
      danger
      :loading="saving"
      @confirm="transitionStatus(selectedEvent, 'Completed')"
    />

    <ConfirmDialog
      v-model="confirmCompleteRegistration"
      title="Mark as completed?"
      :message="`Only do this if ${selectedRegistration?.clientName || 'this client'} came and their animals were treated.`"
      confirm-label="Yes, completed"
      :loading="saving"
      @confirm="completeRegistration"
    />

    <ConfirmDialog
      v-model="confirmDeleteOpen"
      title="Delete this event?"
      :message="`${selectedEvent?.name || ''} · ${shortDate(selectedEvent?.date)} · ${selectedEvent?.location || ''}. It will be deleted permanently.`"
      confirm-label="Delete event"
      danger
      :loading="saving"
      @confirm="handleDeleteEvent"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AnimalDetailModal from '@/components/client-records/AnimalDetailModal.vue'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import DataTable from '@/components/shared/DataTable.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import StatusPill from '@/components/shared/StatusPill.vue'
import EventFormModal from '@/components/events/EventFormModal.vue'
import { logAction } from '@/services/audit-log/logger'
import {
  createEvent,
  deleteEvent,
  fetchEvents,
  updateEvent,
  updateEventRegistration,
  updateEventStatus
} from '@/services/events/eventsService'
import { useAuthStore } from '@/stores/authStore'
import { calcAge } from '@/utils/formatters'
import { useToast } from '@/utils/toast'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const events = ref([])
const search = ref(String(route.query.q || ''))
const statusFilter = ref(String(route.query.status || ''))
const typeFilter = ref(String(route.query.type || ''))
const slotFilter = ref(String(route.query.slots || ''))
const veterinarianFilter = ref(String(route.query.vet || ''))
const dateFrom = ref(String(route.query.from || ''))
const dateTo = ref(String(route.query.to || ''))
const registrationSearch = ref('')
const registrationStatusFilter = ref('')
const registrationAnimalFilter = ref('')

const selectedEvent = ref(null)
const selectedRegistrationId = ref('')
const selectedAnimalId = ref('')
const formOpen = ref(false)
const editingEvent = ref(null)
const confirmStartOpen = ref(false)
const confirmEndOpen = ref(false)
const confirmCompleteRegistration = ref(false)
const confirmDeleteOpen = ref(false)
const rejectionTarget = ref(null)
const animalApprovalTarget = ref(null)
const rejectionReason = ref('')
const otherRejectionReason = ref('')
const rejectionError = ref('')
const completionSummary = ref(null)
const saving = ref(false)

const statusOptions = [
  { label: 'All', value: '' },
  { label: 'Pending', value: 'Pending' },
  { label: 'Published', value: 'Published' },
  { label: 'Completed', value: 'Completed' }
]
const typeOptions = [
  { label: 'All types', value: '' },
  { label: 'Vaccination', value: 'Vaccination' },
  { label: 'Deworming', value: 'Deworming' },
  { label: 'Castration', value: 'Castration' }
]
const slotOptions = [
  { label: 'All slots', value: '' },
  { label: 'Still has space', value: 'open' },
  { label: 'Full', value: 'full' }
]
const registrationStatusOptions = [
  { label: 'All statuses', value: '' },
  { label: 'Pending', value: 'Pending' },
  { label: 'Approved', value: 'Approved' },
  { label: 'Completed', value: 'Completed' },
  { label: 'Rejected', value: 'Rejected' },
  { label: 'Cancelled', value: 'Cancelled' }
]
const animalCategoryOptions = [
  { label: 'All animals', value: '' },
  { label: 'Pet', value: 'pet' },
  { label: 'Livestock', value: 'livestock' }
]
const rejectionReasons = [
  { label: 'Slot unavailable', value: 'Slot unavailable' },
  { label: 'Incomplete info', value: 'Incomplete info' },
  { label: 'Duplicate', value: 'Duplicate' },
  { label: 'Other', value: 'Other' }
]
const eventColumns = [
  {
    name: 'name',
    label: 'Event name',
    field: 'name',
    align: 'left',
    style: 'width: 18%',
    headerStyle: 'width: 18%'
  },
  {
    name: 'type',
    label: 'Event type',
    field: 'type',
    align: 'left',
    style: 'width: 10%',
    headerStyle: 'width: 10%'
  },
  {
    name: 'date',
    label: 'Schedule',
    field: 'date',
    align: 'left',
    style: 'width: 14%',
    headerStyle: 'width: 14%'
  },
  {
    name: 'location',
    label: 'Location',
    field: 'location',
    align: 'left',
    style: 'width: 14%',
    headerStyle: 'width: 14%'
  },
  {
    name: 'registrations',
    label: 'Registered',
    field: 'registrationCount',
    align: 'left',
    style: 'width: 9%',
    headerStyle: 'width: 9%'
  },
  {
    name: 'veterinarian',
    label: 'Veterinarian',
    field: 'veterinarian',
    align: 'left',
    style: 'width: 13%',
    headerStyle: 'width: 13%'
  },
  {
    name: 'lotNo',
    label: 'Medicine lot no.',
    field: 'lotNo',
    align: 'left',
    style: 'width: 14%',
    headerStyle: 'width: 14%'
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'left',
    style: 'width: 8%',
    headerStyle: 'width: 8%'
  }
]
const registrationColumns = [
  { name: 'number', label: '#', field: 'number', align: 'left' },
  { name: 'clientId', label: 'Client ID', field: 'clientId', align: 'left' },
  {
    name: 'clientName',
    label: 'Full name',
    field: 'clientName',
    align: 'left'
  },
  { name: 'contact', label: 'Contact', field: 'contact', align: 'left' },
  { name: 'address', label: 'Address', field: 'address', align: 'left' },
  {
    name: 'animals',
    label: 'Animals',
    field: row => row.animals?.length || 0,
    align: 'left'
  },
  {
    name: 'registeredAt',
    label: 'Registered',
    field: 'registeredAt',
    align: 'left'
  },
  { name: 'status', label: 'Status', field: 'status', align: 'left' },
  { name: 'action', label: 'Action', field: 'id', align: 'left' }
]

const selectedRegistration = computed(
  () =>
    selectedEvent.value?.registrations?.find(
      registration => registration.id === selectedRegistrationId.value
    ) || null
)
const selectedAnimal = computed(
  () =>
    selectedRegistration.value?.animals?.find(
      animal => animal.id === selectedAnimalId.value
    ) || null
)
const animalProfileClient = computed(() => {
  if (!selectedRegistration.value) return null
  return {
    id: selectedRegistration.value.clientId,
    name: selectedRegistration.value.clientName
  }
})
const animalGroups = computed(() => {
  const animals = selectedRegistration.value?.animals || []
  return [
    {
      key: 'pet',
      label: 'Pet',
      animals: animals.filter(
        animal => String(animal.category || '').toLowerCase() === 'pet'
      )
    },
    {
      key: 'livestock',
      label: 'Livestock',
      animals: animals.filter(
        animal => String(animal.category || '').toLowerCase() === 'livestock'
      )
    }
  ]
})
const veterinarianOptions = computed(() => [
  { label: 'All veterinarians', value: '' },
  ...[...new Set(events.value.map(event => event.veterinarian).filter(Boolean))]
    .sort()
    .map(name => ({ label: name, value: name }))
])
const activeFilters = computed(
  () =>
    Number(Boolean(statusFilter.value)) +
    Number(Boolean(typeFilter.value)) +
    Number(Boolean(slotFilter.value)) +
    Number(Boolean(veterinarianFilter.value))
)
const filteredEvents = computed(() => {
  const terms = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean)
  const rows = events.value.filter(event => {
    if (statusFilter.value && event.status !== statusFilter.value) return false
    if (typeFilter.value && event.type !== typeFilter.value) return false
    if (
      slotFilter.value &&
      (slotFilter.value === 'full') !==
        registrationCount(event) >= Number(event.maxRegistrants)
    ) {
      return false
    }
    if (
      veterinarianFilter.value &&
      event.veterinarian !== veterinarianFilter.value
    ) {
      return false
    }
    if (dateFrom.value && event.date < dateFrom.value) return false
    if (dateTo.value && event.date > dateTo.value) return false
    if (terms.length) {
      const haystack = eventSearchText(event)
      if (!terms.every(term => haystack.includes(term))) return false
    }
    return true
  })

  return rows.sort((a, b) => {
    const rank = eventRank(a) - eventRank(b)
    if (rank) return rank
    if (eventRank(a) === 0) {
      const pendingDifference = pendingCount(b) - pendingCount(a)
      if (pendingDifference) return pendingDifference
    }
    return String(a.date).localeCompare(String(b.date))
  })
})
const filteredRegistrations = computed(() => {
  const registrations = selectedEvent.value?.registrations || []
  const terms = registrationSearch.value
    .trim()
    .toLowerCase()
    .split(/\s+/)
    .filter(Boolean)
  const statusOrder = {
    Pending: 0,
    Approved: 1,
    Completed: 2,
    Rejected: 3,
    Cancelled: 4
  }

  return registrations
    .filter(registration => {
      if (
        registrationStatusFilter.value &&
        registration.status !== registrationStatusFilter.value
      ) {
        return false
      }
      if (
        registrationAnimalFilter.value &&
        !(registration.animals || []).some(
          animal =>
            String(animal.category || '').toLowerCase() ===
            registrationAnimalFilter.value
        )
      ) {
        return false
      }
      const haystack = registrationSearchText(registration)
      return terms.every(term => haystack.includes(term))
    })
    .sort(
      (a, b) =>
        (statusOrder[a.status] ?? 9) - (statusOrder[b.status] ?? 9) ||
        String(a.registeredAt).localeCompare(String(b.registeredAt))
    )
    .map((registration, index) => ({ ...registration, number: index + 1 }))
})
const canRespondToAnimal = computed(
  () =>
    authStore.can('events.manage') &&
    selectedEvent.value?.status === 'Published' &&
    ['Pending', 'Approved'].includes(selectedRegistration.value?.status) &&
    selectedAnimal.value?.status === 'Pending'
)
const canCompleteSelectedAnimal = computed(
  () =>
    authStore.can('events.manage') &&
    selectedEvent.value?.status === 'Published' &&
    ['Pending', 'Approved'].includes(selectedRegistration.value?.status)
)
const canApproveRegistration = computed(
  () =>
    authStore.can('events.manage') &&
    selectedEvent.value?.status === 'Published' &&
    selectedRegistration.value?.status === 'Pending' &&
    !selectedRegistration.value?.animals?.every(
      animal => animal.status === 'Rejected'
    )
)
const canRejectRegistration = computed(
  () =>
    authStore.can('events.manage') &&
    selectedEvent.value?.status === 'Published' &&
    ['Pending', 'Approved'].includes(selectedRegistration.value?.status) &&
    !selectedRegistration.value?.animals?.some(
      animal => animal.status === 'Completed'
    )
)
const canCompleteRegistration = computed(
  () =>
    authStore.can('events.manage') &&
    selectedEvent.value?.status === 'Published' &&
    selectedRegistration.value?.status === 'Approved'
)
const registrationNote = computed(() => {
  const registration = selectedRegistration.value
  if (!registration) return { title: '', message: '' }
  if (registration.status === 'Pending') {
    return {
      title: 'Waiting for your decision',
      message: 'Press Approve or Reject at the top.'
    }
  }
  if (registration.status === 'Approved') {
    return {
      title: 'Approved',
      message: 'After their animals are treated, press Mark as completed.'
    }
  }
  if (registration.status === 'Completed') {
    return {
      title: 'Completed',
      message: 'The client and animals have completed this event.'
    }
  }
  return {
    title:
      registration.status === 'Cancelled'
        ? 'Cancelled by the client'
        : 'Rejected by the office',
    message: registration.reason
      ? `Reason: ${registration.reason}`
      : 'This registration is no longer active.'
  }
})
const resolvedRejectionReason = computed(() =>
  rejectionReason.value === 'Other'
    ? otherRejectionReason.value.trim()
    : rejectionReason.value
)
const endEventMessage = computed(() => {
  const registrations = selectedEvent.value?.registrations || []
  const approved = registrations.filter(
    registration => registration.status === 'Approved'
  ).length
  const pending = registrations.filter(
    registration => registration.status === 'Pending'
  ).length
  return `Do this only after the event is over. You cannot undo it. ${approved} approved but not marked completed will be Cancelled (did not show up); ${pending} still pending will be Rejected.`
})
const completionReport = computed(() => {
  const report = {
    Vaccination: {
      label: 'Vaccination',
      route: 'reports-vaccination',
      permission: 'reports.vaccination'
    },
    Deworming: {
      label: 'Livestock',
      route: 'reports-livestock',
      permission: 'reports.livestock'
    },
    Castration: {
      label: 'Castration',
      route: 'reports-castration',
      permission: 'reports.castration'
    }
  }
  return report[selectedEvent.value?.type] || null
})

function eventRank(event) {
  if (event.status === 'Published') return pendingCount(event) ? 0 : 1
  return event.status === 'Pending' ? 2 : 3
}

function eventSearchText(event) {
  const stateWords = {
    Pending: 'pending not started clients cannot see registration not open',
    Published: 'published open to clients live',
    Completed: 'completed finished archived'
  }
  const count = registrationCount(event)
  return [
    event.id,
    event.name,
    event.type,
    event.location,
    event.barangay,
    event.veterinarian,
    event.lotNo,
    event.lotType,
    event.medicine,
    event.status,
    stateWords[event.status],
    count >= Number(event.maxRegistrants) ? 'full' : 'still has space open',
    event.status !== 'Pending' ? `${count} registered` : '',
    pendingCount(event) ? 'pending approval' : '',
    event.date,
    shortDate(event.date),
    formatTime(event.startTime),
    formatTime(event.endTime)
  ]
    .join(' ')
    .toLowerCase()
}

function registrationSearchText(registration) {
  return [
    registration.clientId,
    registration.clientName,
    registration.contact,
    registration.address,
    registration.status,
    registration.reason,
    registration.registeredAt,
    shortDate(registration.registeredAt),
    ...(registration.animals || []).flatMap(animal => [
      animal.id,
      animal.name,
      animal.species,
      animal.breed,
      animal.sex,
      animal.category,
      animal.color
    ])
  ]
    .join(' ')
    .toLowerCase()
}

function clearFilters() {
  statusFilter.value = ''
  typeFilter.value = ''
  slotFilter.value = ''
  veterinarianFilter.value = ''
  dateFrom.value = ''
  dateTo.value = ''
  search.value = ''
}

function registrationCount(event) {
  if (Number.isInteger(event.registrationCount)) return event.registrationCount
  return (event.registrations || []).filter(
    registration => !['Rejected', 'Cancelled'].includes(registration.status)
  ).length
}

function pendingCount(event) {
  return (event.registrations || []).filter(
    registration => registration.status === 'Pending'
  ).length
}

function canCompleteAnimal(animal) {
  return (
    authStore.can('events.manage') &&
    selectedEvent.value?.status === 'Published' &&
    ['Pending', 'Approved'].includes(selectedRegistration.value?.status) &&
    animal.status === 'Approved'
  )
}

function cellClass(event, first = false) {
  return {
    'ev-cell': true,
    'is-published-row': event.status === 'Published',
    'is-first': first && event.status === 'Published' && pendingCount(event) > 0
  }
}

function registrationRowClass(row) {
  return row.status === 'Pending' ? 'is-pending-registration' : ''
}

function shortDate(value) {
  if (!value) return '—'
  return new Date(`${value}T00:00:00`).toLocaleDateString('en-US', {
    month: 'short',
    day: '2-digit',
    year: 'numeric'
  })
}

function formatTime(value) {
  if (!value) return ''
  const [hourValue, minuteValue] = String(value).slice(0, 5).split(':')
  const hourNumber = Number(hourValue)
  const minute = Number(minuteValue)
  const suffix = hourNumber >= 12 ? 'pm' : 'am'
  const hour = hourNumber % 12 || 12
  return minute
    ? `${hour}:${String(minute).padStart(2, '0')}${suffix}`
    : `${hour}${suffix}`
}

function animalAge(animal) {
  return animal.age || (animal.dob ? calcAge(animal.dob) : '—')
}

async function loadEvents() {
  loading.value = true
  error.value = ''
  try {
    events.value = await fetchEvents()
    const eventId = selectedEvent.value?.id || route.query.id
    selectedEvent.value = eventId
      ? events.value.find(event => event.id === eventId) || null
      : null
    const registrationId = String(route.query.registration || '')
    if (
      registrationId &&
      selectedEvent.value?.registrations?.some(
        registration => registration.id === registrationId
      )
    ) {
      selectedRegistrationId.value = registrationId
      router.replace({ query: { ...route.query, registration: undefined } })
    }
    if (
      selectedRegistrationId.value &&
      !selectedEvent.value?.registrations?.some(
        registration => registration.id === selectedRegistrationId.value
      )
    ) {
      selectedRegistrationId.value = ''
      selectedAnimalId.value = ''
    }
  } catch (requestError) {
    error.value =
      requestError?.response?.data?.message || 'Unable to load events.'
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingEvent.value = null
  formOpen.value = true
}

function openEdit(event) {
  if (event.status !== 'Pending') return
  editingEvent.value = event
  formOpen.value = true
}

function openEvent(event) {
  selectedEvent.value = event
  selectedRegistrationId.value = ''
  selectedAnimalId.value = ''
  router.replace({
    query: { ...route.query, id: event.id, registration: undefined }
  })
}

function backToEvents() {
  selectedEvent.value = null
  selectedRegistrationId.value = ''
  selectedAnimalId.value = ''
  router.replace({
    query: { ...route.query, id: undefined, registration: undefined }
  })
}

function openRegistration(registration) {
  selectedRegistrationId.value = registration.id
  selectedAnimalId.value = ''
  registrationSearch.value = ''
}

function closeRegistration() {
  selectedRegistrationId.value = ''
  selectedAnimalId.value = ''
  router.replace({ query: { ...route.query, registration: undefined } })
}

function openAnimal(animal) {
  selectedAnimalId.value = animal.id
}

async function handleSaveEvent(payload) {
  saving.value = true
  try {
    const event = editingEvent.value
      ? await updateEvent(editingEvent.value.id, payload)
      : await createEvent(payload)
    await logAction(
      'Events',
      editingEvent.value ? 'Updated event' : 'Created event',
      event.name,
      `${event.status} · ${event.date}`
    )
    toast.success(
      editingEvent.value
        ? 'Event changes saved.'
        : `Created event ${event.id} (Pending).`
    )
    formOpen.value = false
    editingEvent.value = null
    await loadEvents()
    selectedEvent.value =
      events.value.find(item => item.id === event.id) || event
    router.replace({ query: { ...route.query, id: event.id } })
  } catch (requestError) {
    toast.error(
      requestError?.response?.data?.message || 'Could not save event.'
    )
  } finally {
    saving.value = false
  }
}

async function transitionStatus(event, nextStatus) {
  if (!event) return
  saving.value = true
  try {
    const updated = await updateEventStatus(event.id, nextStatus)
    await logAction(
      'Events',
      nextStatus === 'Published' ? 'Started event' : 'Ended event',
      event.name,
      `${event.id} -> ${nextStatus}`
    )
    selectedEvent.value = updated
    confirmStartOpen.value = false
    confirmEndOpen.value = false
    toast.success(
      nextStatus === 'Published'
        ? 'Event started. Clients can now register.'
        : 'Event ended.'
    )
    await loadEvents()
  } catch (requestError) {
    toast.error(
      requestError?.response?.data?.message || 'Could not update event status.'
    )
  } finally {
    saving.value = false
  }
}

async function saveRegistrationAction(payload, successMessage, actionName) {
  if (!selectedEvent.value || !selectedRegistration.value) return false
  saving.value = true
  try {
    const event = await updateEventRegistration(
      selectedEvent.value.id,
      selectedRegistration.value.id,
      payload
    )
    selectedEvent.value = event
    await logAction(
      'Events',
      actionName,
      `${selectedEvent.value.id} · ${selectedRegistration.value?.clientName || 'Client'}`,
      successMessage
    )
    toast.success(successMessage)
    await loadEvents()
    return true
  } catch (requestError) {
    toast.error(
      requestError?.response?.data?.message ||
        'Could not update this registration.'
    )
    return false
  } finally {
    saving.value = false
  }
}

async function approveRegistration() {
  await saveRegistrationAction(
    { status: 'Approved' },
    `${selectedRegistration.value.clientName} approved.`,
    'Approved event registration'
  )
}

function openRejection(kind) {
  const animal = selectedAnimal.value
  rejectionTarget.value = {
    kind,
    animalId: animal?.id || '',
    animalName: animal?.name || animal?.species || 'Animal'
  }
  if (kind === 'animal') selectedAnimalId.value = ''
  rejectionReason.value = ''
  otherRejectionReason.value = ''
  rejectionError.value = ''
}

function closeRejection() {
  rejectionTarget.value = null
  rejectionError.value = ''
}

async function submitRejection() {
  const reason = resolvedRejectionReason.value.trim()
  if (!reason) {
    rejectionError.value =
      rejectionReason.value === 'Other'
        ? 'Please write the reason.'
        : 'Please choose a reason.'
    return
  }
  if (reason.length > 200) {
    rejectionError.value = 'The reason cannot exceed 200 characters.'
    return
  }

  const target = rejectionTarget.value
  closeRejection()
  if (target?.kind === 'animal') {
    await saveRegistrationAction(
      {
        animalId: target.animalId,
        animalStatus: 'Rejected',
        animalReason: reason
      },
      `${selectedAnimal.value?.name || 'Animal'} rejected.`,
      'Rejected event animal'
    )
  } else {
    await saveRegistrationAction(
      { status: 'Rejected', reason },
      `${selectedRegistration.value?.clientName || 'Client'} rejected.`,
      'Rejected event registration'
    )
  }
}

function openAnimalApproval() {
  if (!selectedAnimal.value) return
  animalApprovalTarget.value = {
    id: selectedAnimal.value.id,
    name: selectedAnimal.value.name || selectedAnimal.value.species || 'Animal'
  }
  selectedAnimalId.value = ''
}

async function approveAnimal() {
  const animal = animalApprovalTarget.value
  if (!animal) return
  animalApprovalTarget.value = null
  await saveRegistrationAction(
    {
      animalId: animal.id,
      animalStatus: 'Approved'
    },
    `${animal.name} approved.`,
    'Approved event animal'
  )
}

async function completeAnimal(animal) {
  if (!animal) return
  const name = animal.name || 'Animal'
  selectedAnimalId.value = ''
  const completed = await saveRegistrationAction(
    {
      animalId: animal.id,
      animalStatus: 'Completed'
    },
    `${name} completed and added to the report.`,
    'Completed event animal'
  )
  if (!completed) return
  const report = completionReport.value
  completionSummary.value = {
    animalNames: [name],
    reportLabel: report?.label || 'Veterinary Service',
    reportRoute: report?.route || '',
    reportPermission: report?.permission || '',
    clientName: selectedRegistration.value?.clientName || '',
    medicine: selectedEvent.value?.medicine || '',
    lotNo: selectedEvent.value?.lotNo || ''
  }
}

async function completeRegistration() {
  confirmCompleteRegistration.value = false
  const registration = selectedRegistration.value
  if (!registration) return
  const animalNames = (registration.animals || [])
    .filter(animal => !['Rejected', 'Completed'].includes(animal.status))
    .map(animal => animal.name || animal.species)
  const completed = await saveRegistrationAction(
    { completeAll: true },
    `${registration.clientName || 'Client'} marked completed.`,
    'Completed event registration'
  )
  if (!completed) return
  const report = completionReport.value
  completionSummary.value = {
    animalNames,
    reportLabel: report?.label || 'Veterinary Service',
    reportRoute: report?.route || '',
    reportPermission: report?.permission || '',
    clientName: registration.clientName || '',
    medicine: selectedEvent.value?.medicine || '',
    lotNo: selectedEvent.value?.lotNo || ''
  }
}

function closeCompletion() {
  completionSummary.value = null
}

async function viewCompletionReport() {
  if (!completionSummary.value?.reportRoute) return
  const query = completionSummary.value.clientName
    ? { q: completionSummary.value.clientName }
    : {}
  const routeName = completionSummary.value.reportRoute
  closeCompletion()
  await router.push({ name: routeName, query })
}

async function handleDeleteEvent() {
  if (!selectedEvent.value) return
  saving.value = true
  try {
    const deletedName = selectedEvent.value.name
    const deletedId = selectedEvent.value.id
    await deleteEvent(deletedId)
    await logAction('Events', 'Deleted event', deletedName, deletedId)
    selectedEvent.value = null
    confirmDeleteOpen.value = false
    router.replace({ query: { ...route.query, id: undefined } })
    toast.success('Event deleted.')
    await loadEvents()
  } catch (requestError) {
    toast.error(
      requestError?.response?.data?.message || 'Could not delete event.'
    )
  } finally {
    saving.value = false
  }
}

watch(
  [
    search,
    statusFilter,
    typeFilter,
    slotFilter,
    veterinarianFilter,
    dateFrom,
    dateTo
  ],
  ([query, status, type, slots, veterinarian, from, to]) => {
    router.replace({
      query: {
        ...route.query,
        q: query || undefined,
        status: status || undefined,
        type: type || undefined,
        slots: slots || undefined,
        vet: veterinarian || undefined,
        from: from || undefined,
        to: to || undefined
      }
    })
  }
)

onMounted(loadEvents)
</script>

<style scoped lang="scss">
$green: #11703f;
$ink: #0f4d2e;
$muted: #4a6354;
$line: #b9d1c1;

.ev-page {
  padding: 22px 28px 40px;
  color: $ink;
  font-family: Inter, system-ui, sans-serif;
}

.ev-head,
.ev-detail-head,
.ev-event-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.ev-accent {
  width: 32px;
  height: 3px;
  margin-bottom: 10px;
  border-radius: 99px;
  background: #7c3aed;
}

.ev-title {
  margin: 0;
  color: $green;
  font-family: inherit;
  font-size: 40px;
  font-weight: 800;
  line-height: 1.1;
}

.ev-sub {
  margin: 8px 0 0;
  color: $muted;
  font-size: 15px;
}

.ev-head-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  flex-wrap: wrap;
}

.ev-btn {
  min-height: 48px;
  padding: 0 22px;
  border-radius: 14px;
  font-family: inherit;
  font-size: 15px;
  font-weight: 700;
}

.ev-btn--outline {
  border: 2px solid $green;
  background: #fff;
  color: $green;
}

.ev-btn--solid {
  min-height: 56px;
  padding: 0 28px;
  background: $green;
  color: #fff;
}

.ev-h2 {
  margin: 22px 0 12px;
  color: $ink;
  font-family: inherit;
  font-size: 26px;
  font-weight: 800;
  line-height: 1.2;
}

.ev-toolbar,
.ev-registration-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 18px;
}

.ev-search,
.ev-registration-search {
  flex: 1 1 auto;
  min-width: 220px;
}

.ev-search :deep(.q-field__control),
.ev-date :deep(.q-field__control),
.ev-registration-toolbar :deep(.q-field__control) {
  min-height: 46px;
  border-radius: 12px;
  background: #fff;
}

.ev-date {
  width: 164px;
}

.ev-range-label {
  color: $ink;
  font-size: 15px;
  font-weight: 700;
}

.ev-filter-panel {
  display: flex;
  min-width: 300px;
  flex-direction: column;
  gap: 8px;
  padding: 14px;
}

.ev-filter-label {
  color: $muted;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.ev-table-wrap {
  overflow: hidden;
  border: 2px solid $line;
  border-radius: 18px;
  background: #f8faf8;
}

.ev-table-wrap :deep(.q-table__container),
.ev-table-wrap :deep(.q-table__card) {
  border: 0;
  border-radius: 0;
  background: transparent;
  box-shadow: none;
}

.ev-table-wrap :deep(.q-table) {
  width: 100%;
  table-layout: fixed;
}

.ev-table-wrap :deep(th),
.ev-table-wrap :deep(td) {
  white-space: normal;
  overflow-wrap: anywhere;
}

.ev-table-wrap :deep(th) {
  padding: 17px 18px;
  background: #dde9e0;
  color: $ink;
  font-family: inherit;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.35px;
  text-transform: uppercase;
}

.ev-cell {
  padding: 20px 18px;
  border-top: 1px solid $line;
  color: $ink;
  font-size: 14px;
  line-height: 1.35;
}

.ev-table-wrap :deep(tbody tr:hover .ev-cell) {
  background: #e8f1ea;
}

.is-published-row {
  background: #fffbea;
}

.is-published-row.is-first {
  box-shadow: inset 5px 0 0 #e0a100;
}

.ev-name {
  font-size: 16px;
  font-weight: 800;
}

.ev-strong {
  font-weight: 700;
}

.ev-type-pill {
  display: inline-block;
  padding: 6px 13px;
  border: 1px solid $line;
  border-radius: 10px;
  background: #e4f0e8;
  color: $ink;
  font-size: 13px;
  font-weight: 700;
}

.ev-medicine {
  color: $green;
  font-size: 12px;
  font-weight: 700;
}

.ev-pending-tag {
  display: inline-block;
  margin-top: 5px;
  padding: 3px 11px;
  border-radius: 99px;
  background: #faeebd;
  color: #7a4b00;
  font-size: 12px;
  font-weight: 700;
}

.ev-back {
  margin-bottom: 12px;
}

.ev-detail-head {
  align-items: center;
  margin-bottom: 18px;
}

.ev-client-head {
  align-items: center;
}

.ev-client-identity,
.ev-client-name-row,
.ev-animal-group-title {
  display: flex;
  align-items: center;
}

.ev-client-identity {
  min-width: 0;
  gap: 14px;
}

.ev-client-avatar {
  display: grid;
  width: 58px;
  height: 58px;
  flex: 0 0 58px;
  place-items: center;
  border-radius: 50%;
  background: #e1eee5;
  color: $green;
}

.ev-client-heading {
  min-width: 0;
}

.ev-client-name-row {
  gap: 12px;
  flex-wrap: wrap;
}

.ev-event-heading {
  align-items: center;
  margin-bottom: 18px;
}

.ev-event-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 14px;
}

.ev-event-title > div:last-child {
  min-width: 0;
}

.ev-event-icon {
  display: grid;
  width: 58px;
  height: 58px;
  flex: none;
  place-items: center;
  border-radius: 15px;
  background: #e1eee5;
  color: $green;
}

.ev-detail-head .ev-title {
  font-size: 36px;
}

.ev-workflow-note {
  margin: 0 0 18px;
  border: 1px solid #e6d9a1;
  background: #fff8df;
  color: #664a00;
  flex-wrap: wrap;
}

.ev-workflow-note--live {
  border-color: #b9d1c1;
  background: #eaf4ec;
  color: $ink;
}

.ev-workflow-note--done {
  border-color: #b9d1c1;
  background: #e7f4e9;
  color: #1b5b32;
}

.ev-workflow-content {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  max-width: 680px;
  white-space: normal;
}

.ev-workflow-content > div {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.ev-workflow-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.ev-info-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 22px;
}

.ev-client-summary {
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px 28px;
  padding: 20px;
  border: 1px solid $line;
  border-radius: 16px;
  background: #eaf3ec;
}

.ev-client-summary .ev-info-card {
  min-height: 0;
  justify-content: flex-start;
  padding: 2px 6px;
  border: 0;
  background: transparent;
}

.ev-event-summary {
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 22px;
  padding: 18px;
  border: 1px solid $line;
  border-radius: 16px;
  background: #eaf3ec;
}

.ev-event-summary-column {
  display: grid;
  align-content: start;
  gap: 14px;
}

.ev-event-summary .ev-info-card {
  min-height: 0;
  justify-content: flex-start;
  padding: 2px 6px;
  border: 0;
  background: transparent;
}

.ev-info-card {
  display: flex;
  min-height: 86px;
  flex-direction: column;
  justify-content: center;
  gap: 6px;
  padding: 14px 16px;
  border: 1px solid $line;
  border-radius: 14px;
  background: #fff;
}

.ev-info-card > span {
  color: $muted;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
}

.ev-info-card strong {
  color: $ink;
  font-size: 15px;
}

.ev-info-card small {
  color: $muted;
  font-size: 12px;
  font-weight: 500;
}

.ev-section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}

.ev-section-head h2 {
  margin: 0;
  color: $ink;
  font-size: 24px;
  font-weight: 800;
}

.ev-section-head p {
  margin: 5px 0 0;
  color: $muted;
}

.ev-registration-heading {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.ev-reg-stats {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.ev-reg-stat {
  display: inline-flex;
  align-items: center;
  min-height: 28px;
  padding: 4px 11px;
  border: 1px solid #b9d1c1;
  border-radius: 99px;
  background: #eaf4ec;
  color: #1b5b32;
  font-size: 12px;
  font-weight: 700;
}

.ev-reg-stat--pending {
  border-color: #e6d9a1;
  background: #fff8df;
  color: #664a00;
}

.ev-registrations {
  padding-top: 18px;
  border-top: 1px solid $line;
}

.ev-registration-toolbar {
  margin-top: 15px;
}

.ev-registration-filter {
  width: 180px;
}

.ev-registration-table :deep(.q-table__card) {
  border: 1px solid $line;
  border-radius: 15px;
}

.ev-registration-table :deep(.q-table__middle) {
  max-height: 440px;
  overflow-y: auto;
}

.ev-registration-table :deep(thead tr th) {
  position: sticky;
  z-index: 1;
  top: 0;
  background: #e5eee7;
}

.ev-registration-table :deep(tbody tr.is-pending-registration td) {
  background: #fffbea;
}

.ev-registration-table :deep(tbody tr.is-pending-registration:hover td) {
  background: #fff4d1;
}

.ev-locked-state,
.ev-empty-inline {
  padding: 28px 16px;
  border: 1px dashed $line;
  border-radius: 15px;
  background: #fff;
  color: $muted;
  text-align: center;
}

.ev-locked-state h3 {
  margin: 8px 0 4px;
  color: $ink;
  font-size: 20px;
  font-weight: 800;
}

.ev-locked-state p {
  margin: 0;
}

.ev-registration-note {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin: 18px 0;
  padding: 14px 18px;
  border: 1px solid #e6d9a1;
  border-radius: 14px;
  background: #fff8df;
  color: #664a00;
}

.ev-registration-note--good {
  border-color: #b9d1c1;
  background: #eaf4ec;
  color: $ink;
}

.ev-registration-note--pending {
  border-color: #e6b9b9;
  background: #fff1f1;
  color: #8e2525;
}

.ev-registration-note--bad {
  border-color: #e6b9b9;
  background: #fff0f0;
  color: #8e2525;
}

.ev-animal-groups {
  display: grid;
  gap: 20px;
}

.ev-animal-section-heading {
  margin: 28px 0 16px;
  text-align: center;
}

.ev-animal-section-heading h2 {
  margin: 0;
  color: $ink;
  font-size: 24px;
  font-weight: 800;
}

.ev-animal-section-heading p {
  margin: 5px 0 0;
  color: $muted;
}

.ev-animal-group {
  overflow: hidden;
  border: 1px solid $line;
  border-radius: 16px;
  background: #fff;
}

.ev-animal-group-title {
  gap: 12px;
}

.ev-animal-group-icon {
  display: grid;
  width: 44px;
  height: 44px;
  flex: none;
  place-items: center;
  border-radius: 50%;
  background: #fff;
  color: $green;
}

.ev-animal-group .ev-section-head {
  padding: 16px 18px;
  margin: 0;
  background: #eef4ef;
}

.ev-animal-table {
  width: 100%;
}

.ev-animal-row {
  display: grid;
  grid-template-columns: 1.1fr 1.3fr 0.5fr 0.55fr 0.9fr 1.15fr;
  align-items: center;
  gap: 12px;
  min-height: 62px;
  padding: 10px 16px;
  border-top: 1px solid #e3ebe5;
  color: $ink;
  font-size: 13px;
}

.ev-animal-row--head {
  min-height: 42px;
  background: #fafcfb;
  color: $muted;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
}

.ev-animal-identity {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 9px;
  padding: 0;
  border: 0;
  background: transparent;
  color: $ink;
  cursor: pointer;
  text-align: left;
}

.ev-animal-avatar {
  display: grid;
  width: 32px;
  height: 32px;
  flex: none;
  place-items: center;
  border-radius: 50%;
  background: #e4f0e8;
  color: $green;
  font-weight: 800;
}

.ev-animal-status {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.ev-reject-card {
  width: min(460px, 94vw);
  border-radius: 16px;
}

.ev-reason-options {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin: 12px 0;
}

.ev-approval-card {
  width: min(460px, 94vw);
  border-radius: 16px;
}

.ev-approval-medicine {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  padding: 14px;
  border: 1px solid $line;
  border-radius: 12px;
  background: #f0f6f1;
}

.ev-approval-medicine > div {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.ev-approval-medicine span {
  color: $muted;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
}

.ev-approval-medicine strong {
  color: $ink;
}

.ev-completion-card {
  width: min(420px, 94vw);
  border-radius: 16px;
}

@media (max-width: 1100px) {
  .ev-head,
  .ev-detail-head,
  .ev-event-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .ev-head-actions {
    justify-content: flex-start;
  }

  .ev-info-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .ev-client-summary {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .ev-event-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .ev-animal-row {
    grid-template-columns: 1fr 1.2fr 0.6fr 0.7fr;
  }

  .ev-animal-row > :nth-child(5),
  .ev-animal-row > :nth-child(6) {
    grid-column: span 2;
  }
}

@media (max-width: 700px) {
  .ev-page {
    padding: 18px 14px 28px;
  }

  .ev-title {
    font-size: 34px;
  }

  .ev-detail-head .ev-title {
    font-size: 30px;
  }

  .ev-event-heading {
    align-items: flex-start;
  }

  .ev-event-title .ev-title {
    font-size: 30px;
  }

  .ev-workflow-actions {
    justify-content: flex-start;
  }

  .ev-toolbar,
  .ev-registration-toolbar {
    align-items: stretch;
    flex-wrap: wrap;
  }

  .ev-search,
  .ev-registration-search {
    flex-basis: 100%;
  }

  .ev-date,
  .ev-registration-filter {
    flex: 1 1 140px;
    width: auto;
  }

  .ev-info-grid {
    grid-template-columns: 1fr;
  }

  .ev-client-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    padding: 16px;
  }

  .ev-client-identity {
    align-items: flex-start;
  }

  .ev-client-avatar {
    width: 46px;
    height: 46px;
    flex-basis: 46px;
  }

  .ev-approval-medicine {
    grid-template-columns: 1fr;
  }

  .ev-event-summary {
    grid-template-columns: 1fr;
  }

  .ev-table-wrap :deep(.q-table) {
    min-width: 940px;
  }

  .ev-animal-row {
    grid-template-columns: 1fr 1fr;
  }

  .ev-animal-row--head {
    display: none;
  }

  .ev-animal-row > * {
    min-width: 0;
  }

  .ev-animal-row > :nth-child(5),
  .ev-animal-row > :nth-child(6) {
    grid-column: auto;
  }
}
</style>
