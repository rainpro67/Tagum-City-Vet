<template>
  <div class="incidents-page">
    <!-- Header -->
    <header class="inc-head no-print">
      <div>
        <div class="inc-title-bar"></div>
        <h1>Reported Incidents</h1>
        <p class="inc-sub">Incidents reported by the public.</p>
      </div>

      <div class="inc-actions" ref="actionsWrap">
        <button type="button" class="inc-btn inc-btn--outline" @click="router.push('/heat-map')">
          Heat map
        </button>
        <button
          type="button"
          class="inc-btn inc-btn--outline"
          :class="{ 'is-active': filtersOpen || hasExtraFilters }"
          :aria-expanded="String(filtersOpen)"
          @click.stop="toggleFiltersPopover"
        >
          Filters
          <span v-if="hasExtraFilters" class="inc-dot" aria-hidden="true"></span>
        </button>

        <!-- Filters Popover -->
        <div
          v-if="filtersOpen"
          ref="filterPopover"
          class="inc-filter-popover"
          role="dialog"
          aria-label="Filter incidents"
        >
          <div class="fp-head">
            <div>
              <h3>Filters</h3>
              <p>Narrow down the incidents in the list.</p>
            </div>
            <button type="button" class="fp-close" aria-label="Close filters" @click="filtersOpen = false">×</button>
          </div>

          <div class="fp-section">
            <label class="fp-label" for="fp-type">TYPE OF INCIDENT</label>
            <select id="fp-type" v-model="draftFilters.type" class="fp-select" @change="refreshPreviewCount">
              <option value="all">All types</option>
              <option v-for="t in INCIDENT_TYPES" :key="t.value" :value="t.value">{{ t.label }}</option>
            </select>
          </div>

          <div class="fp-section">
            <label class="fp-label" for="fp-animal">ANIMAL</label>
            <select id="fp-animal" v-model="draftFilters.animal" class="fp-select" @change="refreshPreviewCount">
              <option value="all">All animals</option>
              <option v-for="animal in animalOptions" :key="animal" :value="animal">{{ animal }}</option>
            </select>
          </div>

          <div class="fp-footer">
            <button type="button" class="fp-reset" @click="resetFilters">Reset all</button>
            <button type="button" class="fp-apply" @click="applyFilters">
              Show {{ previewCount }} {{ previewCount === 1 ? 'incident' : 'incidents' }}
            </button>
          </div>
        </div>
        <button type="button" class="inc-btn inc-btn--outline" :disabled="printing" @click="printPage(false)">
          {{ printing ? 'Preparing…' : 'Print' }}
        </button>

        <div class="inc-export-wrap" ref="exportWrap">
          <button
            type="button"
            class="inc-btn inc-btn--outline"
            :aria-expanded="String(exportMenuOpen)"
            @click="exportMenuOpen = !exportMenuOpen"
          >
            Export <span class="inc-caret">▾</span>
          </button>
          <div v-if="exportMenuOpen" class="inc-dropdown" role="menu">
            <button type="button" role="menuitem" class="inc-drop-item" @click="handleExportXlsx">
              <strong>Excel (.xlsx)</strong>
              <small>Laid out like your paper form - recommended</small>
            </button>
            <button type="button" role="menuitem" class="inc-drop-item" @click="handleExportPdf">
              <strong>PDF</strong>
              <small>Landscape, ready to print</small>
            </button>
            <button type="button" role="menuitem" class="inc-drop-item" @click="handleExportCsv">
              <strong>CSV</strong>
              <small>Plain data, no form layout</small>
            </button>
          </div>
        </div>

        <button type="button" class="inc-btn inc-btn--primary" @click="addDialog = true">
          + Add incident
        </button>
      </div>
    </header>

    <!-- 4 KPI Status Cards -->
    <section class="inc-kpis no-print" aria-label="Incident status summary">
      <button
        type="button"
        class="inc-kpi inc-kpi--total"
        :class="{ active: filters.status === 'all' }"
        :aria-pressed="String(filters.status === 'all')"
        @click="selectStatus('all')"
      >
        <span>Total incidents</span>
        <strong>{{ counts.total }}</strong>
      </button>

      <button
        type="button"
        class="inc-kpi inc-kpi--received"
        :class="{ active: filters.status === 0 }"
        :aria-pressed="String(filters.status === 0)"
        @click="selectStatus(0)"
      >
        <span>Received</span>
        <strong>{{ counts.received }}</strong>
      </button>

      <button
        type="button"
        class="inc-kpi inc-kpi--progress"
        :class="{ active: filters.status === 1 }"
        :aria-pressed="String(filters.status === 1)"
        @click="selectStatus(1)"
      >
        <span>In progress</span>
        <strong>{{ counts.in_progress }}</strong>
      </button>

      <button
        type="button"
        class="inc-kpi inc-kpi--resolved"
        :class="{ active: filters.status === 2 }"
        :aria-pressed="String(filters.status === 2)"
        @click="selectStatus(2)"
      >
        <span>Resolved</span>
        <strong>{{ counts.resolved }}</strong>
      </button>
    </section>

    <!-- Search & Date Range Bar -->
    <section class="inc-toolbar no-print" aria-label="Search and date filters">
      <label class="inc-search">
        <svg viewBox="0 0 20 20" aria-hidden="true">
          <circle cx="8.5" cy="8.5" r="5.5" />
          <path d="M12.8 12.8 17 17" />
        </svg>
        <input
          v-model="filters.q"
          type="text"
          placeholder="Search incident no., name or barangay.."
          aria-label="Search incident no., name or barangay"
          @input="debouncedReload"
        >
        <button
          v-if="filters.q"
          type="button"
          class="inc-clear-q"
          aria-label="Clear search"
          @click="clearSearch"
        >×</button>
      </label>

      <div class="inc-dates">
        <span class="inc-date-lbl">From</span>
        <input
          v-model="filters.from"
          type="date"
          aria-label="From date"
          @change="reloadFromStart"
        >
        <span class="inc-date-sep">–</span>
        <span class="inc-date-lbl">To</span>
        <input
          v-model="filters.to"
          type="date"
          aria-label="To date"
          @change="reloadFromStart"
        >
      </div>
    </section>

    <!-- Record Count -->
    <div class="inc-count-bar no-print">
      <b>{{ meta.total }}</b> of {{ meta.total_all }} records
    </div>

    <div v-if="loadError" class="inc-error no-print" role="alert">{{ loadError }}</div>

    <!-- Table Card -->
    <section class="inc-table-card no-print" aria-label="Reported incidents table">
      <div class="inc-table-scroll">
        <table class="inc-table">
          <thead>
            <tr>
              <th class="col-no">NO.</th>
              <th class="col-date">DATE</th>
              <th class="col-incno">INCIDENT NO.</th>
              <th class="col-rep">REPORTED BY</th>
              <th class="col-addr">ADDRESS</th>
              <th class="col-type">TYPE</th>
              <th class="col-animal">ANIMAL</th>
              <th class="col-days">DAYS OPEN</th>
              <th class="col-status">STATUS</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading && rows.length === 0">
              <td colspan="9" class="inc-empty">Loading reported incidents…</td>
            </tr>
            <tr v-else-if="rows.length === 0">
              <td colspan="9" class="inc-empty">No incidents match your current filters.</td>
            </tr>
            <tr
              v-for="(row, index) in rows"
              :key="row.id"
              class="inc-row"
              :class="{ 'is-selected': active?.id === row.id }"
              tabindex="0"
              @click="openDetail(row)"
              @keydown.enter.prevent="openDetail(row)"
            >
              <td class="col-no">{{ index + 1 }}</td>
              <td class="col-date">{{ formatShortDate(row.incident_date) }}</td>
              <td class="col-incno">{{ row.incident_no }}</td>
              <td class="col-rep">
                <div class="inc-rep-name">
                  {{ row.reporter_name || 'Anonymous' }}
                  <span v-if="row.reporter_banned" class="inc-ban-tag">Banned</span>
                </div>
                <div class="inc-rep-contact">{{ formatContact(row.contact) || '—' }}</div>
              </td>
              <td class="col-addr">{{ formatAddress(row) }}</td>
              <td class="col-type">
                <div class="inc-type-main">{{ row.type_label }}</div>
                <div v-if="row.specific_details" class="inc-type-sub">{{ row.specific_details }}</div>
              </td>
              <td class="col-animal">{{ row.animal }}</td>
              <td class="col-days">
                <span :class="{ 'is-overdue': row.status < 2 && daysOpen(row) >= 7 }">
                  {{ daysOpen(row) }} d
                </span>
              </td>
              <td class="col-status">
                <span class="inc-status" :class="statusClass(row.status)">
                  {{ statusLabel(row.status) }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Footer Pagination -->
    <footer class="inc-footer no-print">
      <div class="inc-showing">
        Showing <b>{{ rows.length }}</b> of <b>{{ meta.total }}</b>
      </div>
      <div class="inc-footer-actions">
        <button
          v-if="limit > 10 && rows.length > 10"
          type="button"
          class="inc-btn inc-btn--outline"
          :disabled="loading"
          @click="showLess"
        >
          Show less
        </button>
        <button
          v-if="meta.has_more"
          type="button"
          class="inc-btn inc-btn--primary"
          :disabled="loading"
          @click="showMore"
        >
          {{ loading ? 'Loading…' : `Show ${Math.min(10, meta.total - rows.length)} more` }}
        </button>
      </div>
    </footer>

    <!-- Official Paper Print Sheet (visible only when printing / exporting PDF) -->
    <section class="inc-print-only" aria-hidden="true">
      <div class="inc-print-head">
        <img :src="logoUrl" alt="Tagum City Veterinary Office Seal" class="inc-print-logo">
        <div>
          <div class="inc-print-rep">Republic of the Philippines</div>
          <div class="inc-print-off">Tagum City Veterinary Office</div>
          <h2 class="inc-print-title">Reported Incidents Log</h2>
          <div class="inc-print-meta">Printed: {{ printedDateText }} · {{ printData.length }} record(s)</div>
        </div>
      </div>

      <table class="inc-print-table">
        <thead>
          <tr>
            <th>NO.</th>
            <th>DATE</th>
            <th>INCIDENT NO.</th>
            <th>REPORTED BY</th>
            <th>LOCATION</th>
            <th>TYPE</th>
            <th>ANIMAL</th>
            <th>STATUS</th>
            <th>DAYS</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, idx) in printData" :key="'p-' + row.id">
            <td>{{ idx + 1 }}</td>
            <td>{{ formatShortDate(row.incident_date) }}</td>
            <td>{{ row.incident_no }}</td>
            <td>
              <b>{{ row.reporter_name || 'Anonymous' }}</b>
              <div v-if="row.contact">{{ formatContact(row.contact) }}</div>
            </td>
            <td>{{ formatAddress(row) }}</td>
            <td>
              <b>{{ row.type_label }}</b>
              <div v-if="row.specific_details">{{ row.specific_details }}</div>
            </td>
            <td>{{ row.animal }}</td>
            <td>{{ statusLabel(row.status) }}</td>
            <td>{{ daysOpen(row) }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- Right Slide-Over Incident Drawer -->
    <div
      v-if="active"
      class="inc-drawer-backdrop no-print"
      role="dialog"
      aria-modal="true"
      :aria-label="`Incident ${active.incident_no} details`"
      @click.self="closeDetail"
    >
      <aside class="inc-drawer">
        <header class="drw-head">
          <div>
            <h2>{{ active.type_label }}</h2>
            <p>{{ active.incident_no }} · {{ statusLabel(active.status) }}</p>
          </div>
          <div class="drw-head-actions">
            <button type="button" class="drw-map-btn" @click="viewOnMap(active)">View on map</button>
            <button type="button" class="drw-close" aria-label="Close details" @click="closeDetail">×</button>
          </div>
        </header>

        <div class="drw-body">
          <div class="drw-grid-2">
            <div class="drw-field">
              <label>ANIMAL</label>
              <div>{{ active.animal }}</div>
            </div>
            <div class="drw-field">
              <label>DATE RECEIVED</label>
              <div>{{ formatShortDate(active.incident_date) }}</div>
            </div>
          </div>

          <div class="drw-field">
            <label>LOCATION</label>
            <div>{{ formatAddress(active) }}</div>
          </div>

          <div class="drw-field">
            <label>SPECIFIED</label>
            <div>{{ active.specific_details || '—' }}</div>
          </div>

          <div class="drw-field">
            <label>WHAT HAPPENED</label>
            <div>{{ active.details }}</div>
          </div>

          <div class="drw-grid-2">
            <div class="drw-field">
              <label>REPORTED BY</label>
              <div>
                {{ active.reporter_name || 'Anonymous' }}
                <span v-if="active.reporter_banned" class="inc-ban-tag">Banned</span>
              </div>
            </div>
            <div class="drw-field">
              <label>CONTACT</label>
              <div>{{ formatContact(active.contact) || '—' }}</div>
            </div>
          </div>

          <!-- Photos of the Animal -->
          <div class="drw-section">
            <label class="drw-sec-lbl">PHOTOS OF THE ANIMAL</label>
            <div class="drw-photo-box">
              <button type="button" class="drw-expand-btn" @click="photoModalOpen = true">
                <span aria-hidden="true">↗</span> Expand
              </button>

              <img
                v-if="currentPhotoUrl"
                :src="currentPhotoUrl"
                :alt="`${active.animal} photo ${photoIndex + 1}`"
                class="drw-photo-img"
              >
              <div v-else class="drw-photo-placeholder">
                <svg viewBox="0 0 64 64" aria-hidden="true">
                  <circle cx="32" cy="22" r="11" />
                  <path d="M14 52c2-11 10-17 18-17s16 6 18 17" />
                </svg>
                <span>Photo {{ photoIndex + 1 }} of {{ photoSlots }} · {{ active.animal }}</span>
              </div>
            </div>

            <div class="drw-dots" role="tablist" aria-label="Animal photos">
              <button
                v-for="idx in photoSlots"
                :key="idx"
                type="button"
                class="drw-dot"
                :class="{ active: photoIndex === idx - 1 }"
                :aria-label="`View photo ${idx}`"
                @click="photoIndex = idx - 1"
              ></button>
            </div>
          </div>

          <!-- Progress Timeline -->
          <div class="drw-section">
            <label class="drw-sec-lbl">PROGRESS</label>
            <ul class="drw-timeline">
              <li class="is-done">
                <span class="tl-dot"></span>
                <div>
                  <strong>Received</strong>
                  <small>{{ formatShortDate(active.incident_date) }}</small>
                </div>
              </li>
              <li :class="{ 'is-done': active.status >= 1 }">
                <span class="tl-dot"></span>
                <div>
                  <strong>In progress</strong>
                  <small>{{ active.status >= 1 ? formatShortDate(active.acknowledged_at || active.updated_at) : 'Not yet' }}</small>
                </div>
              </li>
              <li :class="{ 'is-done': active.status === 2 }">
                <span class="tl-dot"></span>
                <div>
                  <strong>Resolved</strong>
                  <small>{{ active.status === 2 ? formatShortDate(active.resolved_at || active.updated_at) : 'Not yet' }}</small>
                </div>
              </li>
            </ul>

            <div class="drw-note-box">
              <label for="drw-action-note">ACTION TAKEN / FIELD NOTES</label>
              <textarea
                id="drw-action-note"
                v-model="editAction"
                rows="2"
                placeholder="Add dispatch or resolution notes..."
              ></textarea>
              <div v-if="noteChanged" class="drw-note-save">
                <button type="button" class="inc-btn inc-btn--outline" :disabled="saving" @click="saveActionNote">
                  Save note
                </button>
              </div>
            </div>
          </div>

          <!-- Incident Handling -->
          <div class="drw-section">
            <label class="drw-sec-lbl">INCIDENT HANDLING</label>
            <div class="drw-ban-card">
              <div class="drw-ban-top">
                <div>
                  <strong>{{ active.reporter_banned ? 'Reporter is banned' : 'Ban reporter' }}</strong>
                  <p>
                    {{
                      active.reporter_banned
                        ? `${active.reporter_name} is currently restricted from sending incident reports.`
                        : `Restricts ${active.reporter_name || 'this reporter'}'s access to sending incident reports for the time you choose.`
                    }}
                  </p>
                </div>
                <button
                  v-if="active.reporter_banned"
                  type="button"
                  class="drw-ban-btn is-lift"
                  :disabled="banSaving"
                  @click="submitBanToggle"
                >
                  {{ banSaving ? 'Saving…' : 'Lift ban' }}
                </button>
                <button
                  v-else
                  type="button"
                  class="drw-ban-btn"
                  :disabled="banSaving || isAnonymousReporter"
                  :title="isAnonymousReporter ? 'Anonymous reporters cannot be banned by name' : 'Ban reporter'"
                  @click="banPanelOpen = !banPanelOpen"
                >
                  Ban
                </button>
              </div>

              <div v-if="banPanelOpen && !active.reporter_banned" class="drw-ban-form">
                <p class="drw-ban-question">
                  Ban <strong>{{ active.reporter_name }}</strong>
                  <span v-if="active.contact">({{ formatContact(active.contact) }})</span>
                  from sending reports for how long?
                </p>
                <div class="drw-ban-durations">
                  <button
                    v-for="opt in banDurations"
                    :key="opt.value"
                    type="button"
                    class="drw-dur-pill"
                    :class="{ active: banDuration === opt.value }"
                    :aria-pressed="String(banDuration === opt.value)"
                    @click="banDuration = opt.value"
                  >
                    {{ opt.label }}
                  </button>
                </div>
                <p class="drw-ban-expiry">{{ banExpiryText }}</p>
                <span class="drw-ban-reason-label">Reason for the ban</span>
                <div class="drw-ban-reasons" role="group" aria-label="Reason for the ban">
                  <button
                    v-for="reason in banReasons"
                    :key="reason"
                    type="button"
                    class="drw-ban-reason-option"
                    :class="{ active: banReason === reason }"
                    :aria-pressed="String(banReason === reason)"
                    @click="banReason = reason"
                  >
                    {{ reason }}
                  </button>
                </div>
                <div class="drw-ban-actions">
                  <button type="button" class="drw-ban-cancel" @click="banPanelOpen = false">Cancel</button>
                  <button type="button" class="drw-ban-confirm" :disabled="banSaving" @click="submitBanToggle">
                    {{ banSaving ? 'Banning…' : 'Ban reporter' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <footer class="drw-footer">
          <div class="drw-footer-row">
            <button
              type="button"
              class="drw-primary-btn"
              :disabled="saving"
              @click="advanceStatus"
            >
              {{ primaryActionLabel }}
            </button>
            <button
              type="button"
              class="drw-secondary-btn"
              :disabled="saving || active.status === 2"
              @click="markAlreadyReported"
            >
              Already reported
            </button>
          </div>

          <div v-if="confirmDeleteOpen" class="drw-delete-confirm">
            <span>Delete {{ active.incident_no }} permanently?</span>
            <div>
              <button type="button" class="inc-btn inc-btn--ghost" @click="confirmDeleteOpen = false">Cancel</button>
              <button type="button" class="drw-delete-yes" :disabled="saving" @click="deleteIncident(active)">
                {{ saving ? 'Deleting…' : 'Yes, delete' }}
              </button>
            </div>
          </div>
          <button
            v-else
            type="button"
            class="drw-delete-btn"
            :disabled="saving"
            @click="confirmDeleteOpen = true"
          >
            <svg viewBox="0 0 16 16" aria-hidden="true">
              <path d="M2.5 4.2h11M6 4.2V2.6h4v1.6M4.2 4.2l.7 9.2h6.2l.7-9.2" />
            </svg>
            Delete incident
          </button>
        </footer>
      </aside>
    </div>

    <!-- Expanded Photo Lightbox -->
    <div
      v-if="photoModalOpen && active"
      class="inc-lightbox-backdrop no-print"
      role="dialog"
      aria-modal="true"
      :aria-label="`${active.type_label} ${active.incident_no} photo ${photoIndex + 1} of ${photoSlots}`"
      @click.self="photoModalOpen = false"
    >
      <div class="lb-shell">
        <div class="lb-top">
          <div class="lb-caption">
            {{ active.type_label }} · {{ active.incident_no }} · Photo {{ photoIndex + 1 }} of {{ photoSlots }}
          </div>
          <button
            type="button"
            class="lb-close"
            aria-label="Close expanded photo"
            @click="photoModalOpen = false"
          >×</button>
        </div>

        <div class="lb-frame">
          <div class="lb-stage">
            <button
              type="button"
              class="lb-nav lb-prev"
              aria-label="Previous photo"
              @click="prevPhoto"
            >‹</button>

            <img
              v-if="currentPhotoUrl"
              :src="currentPhotoUrl"
              :alt="`${active.animal} photo ${photoIndex + 1}`"
              class="lb-img"
            >
            <div v-else class="lb-placeholder">
              <svg viewBox="0 0 64 64" aria-hidden="true">
                <circle cx="32" cy="22" r="11" />
                <path d="M14 52c2-11 10-17 18-17s16 6 18 17" />
              </svg>
              <span>Photo {{ photoIndex + 1 }} of {{ photoSlots }} · {{ active.animal }}</span>
            </div>

            <button
              type="button"
              class="lb-nav lb-next"
              aria-label="Next photo"
              @click="nextPhoto"
            >›</button>
          </div>
        </div>

        <div class="lb-thumbs" role="tablist" aria-label="Photo thumbnails">
          <button
            v-for="idx in photoSlots"
            :key="'lb-t-' + idx"
            type="button"
            class="lb-thumb"
            :class="{ active: photoIndex === idx - 1 }"
            :aria-label="`Select photo ${idx}`"
            @click="photoIndex = idx - 1"
          >
            <img
              v-if="activePhotos[idx - 1]"
              :src="activePhotos[idx - 1]"
              :alt="`Thumbnail ${idx}`"
            >
            <svg v-else viewBox="0 0 64 64" aria-hidden="true">
              <circle cx="32" cy="22" r="11" />
              <path d="M14 52c2-11 10-17 18-17s16 6 18 17" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Add Incident Dialog -->
    <q-dialog v-model="addDialog">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Incident</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitIncident">
          <q-card-section class="q-gutter-y-sm">
            <div class="row q-col-gutter-sm">
              <div class="col-12 col-sm-6">
                <q-select
                  v-model="form.type_index"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Type *"
                  :options="INCIDENT_TYPES.map(t => ({ label: t.label, value: t.value }))"
                />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.animal" outlined dense label="Animal *" placeholder="e.g. Dog, Cat, Pig" />
              </div>
              <div class="col-12">
                <q-input
                  v-model="form.specific_details"
                  outlined
                  dense
                  label="Specific incident note (optional)"
                  placeholder="e.g. Animal cruelty, Snake on the loose"
                />
              </div>
              <div class="col-12 col-sm-6">
                <q-select v-model="form.barangay" outlined dense label="Barangay *" :options="BARANGAY_NAMES" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.purok" outlined dense label="Purok" placeholder="e.g. 3" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.reporter_name" outlined dense label="Reporter name" placeholder="Optional (defaults to Anonymous)" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.contact" outlined dense label="Contact no." placeholder="09xx xxx xxxx" />
              </div>
              <div class="col-12">
                <q-input v-model="form.landmark" outlined dense label="Landmark" placeholder="Near the public market" />
              </div>
              <div class="col-12">
                <q-input v-model="form.details" outlined type="textarea" rows="3" label="What happened? *" />
              </div>
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save incident" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import logoUrl from '@/assets/cvo-seal.png'
import { BARANGAY_NAMES, INCIDENT_TYPES } from '@/assets/tagumBarangays'
import { incidentsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const router = useRouter()
const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const printing = ref(false)
const banSaving = ref(false)
const loadError = ref('')
const rows = ref([])
const printData = ref([])
const limit = ref(10)
const filtersOpen = ref(false)
const exportMenuOpen = ref(false)
const exportWrap = ref(null)
const filterPopover = ref(null)
const actionsWrap = ref(null)
const animalOptions = ref(['Dog', 'Cat', 'Chicken', 'Pig', 'Cattle', 'Carabao', 'Goat', 'Snake', 'Monkey'])
const previewCount = ref(0)

const addDialog = ref(false)
const active = ref(null)
const editAction = ref('')
const photoIndex = ref(0)
const photoModalOpen = ref(false)
const banPanelOpen = ref(false)
const banDuration = ref('7d')
const banReason = ref('Fake or prank')
const confirmDeleteOpen = ref(false)

const banDurations = [
  { value: '24h', label: '1 day' },
  { value: '3d', label: '3 days' },
  { value: '7d', label: '7 days' },
  { value: '30d', label: '30 days' },
  { value: 'permanent', label: 'Permanent' },
]
const banReasons = [
  'Fake or prank',
  'Repeated false reports',
  'Wrong or unclear info',
  'Abusive or inappropriate',
  'Other',
]

const meta = reactive({
  total: 0,
  total_all: 0,
  showing: 0,
  has_more: false,
})

const counts = reactive({
  total: 0,
  received: 0,
  in_progress: 0,
  resolved: 0,
})

const filters = reactive({
  q: '',
  type: 'all',
  status: 'all',
  barangay: 'all',
  animal: 'all',
  from: '',
  to: '',
})

const draftFilters = reactive({
  type: 'all',
  animal: 'all',
})

const form = reactive({
  type_index: 0,
  animal: 'Dog',
  specific_details: '',
  barangay: 'Apokon',
  purok: '',
  reporter_name: '',
  contact: '',
  landmark: '',
  details: '',
})

const hasExtraFilters = computed(() => (
  filters.status !== 'all'
  || filters.type !== 'all'
  || filters.animal !== 'all'
  || filters.barangay !== 'all'
))
const printedDateText = computed(() => new Date().toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }))

const activePhotos = computed(() => (Array.isArray(active.value?.photos) ? active.value.photos.filter(Boolean) : []))
const photoSlots = computed(() => Math.max(3, activePhotos.value.length))
const currentPhotoUrl = computed(() => activePhotos.value[photoIndex.value] || '')
const noteChanged = computed(() => (active.value?.action_taken || '') !== editAction.value)
const isAnonymousReporter = computed(() => {
  const name = (active.value?.reporter_name || '').trim().toLowerCase()
  return !name || name === 'anonymous'
})
const primaryActionLabel = computed(() => {
  if (!active.value) return ''
  if (active.value.status === 0) return 'Mark as in progress'
  if (active.value.status === 1) return 'Mark as resolved'
  return 'Reopen incident'
})
const banExpiryText = computed(() => {
  if (banDuration.value === 'permanent') {
    return "They can't send incident reports until the ban is lifted."
  }
  const daysByDuration = { '24h': 1, '3d': 3, '7d': 7, '30d': 30 }
  const expiresAt = new Date()
  expiresAt.setDate(expiresAt.getDate() + daysByDuration[banDuration.value])
  const date = expiresAt.toLocaleDateString('en-US', {
    month: '2-digit',
    day: '2-digit',
    year: '2-digit',
  })
  return `They can't send incident reports until ${date}.`
})

let searchTimer = null
let landscapeStyleEl = null

function statusLabel(s) {
  return s === 2 ? 'Resolved' : s === 1 ? 'In progress' : 'Received'
}

function statusClass(s) {
  return s === 2 ? 'is-resolved' : s === 1 ? 'is-progress' : 'is-received'
}

function formatShortDate(value) {
  if (!value) return '—'
  const text = String(value).slice(0, 10)
  const parts = text.split('-')
  if (parts.length === 3) {
    return `${parts[1]}/${parts[2]}/${parts[0].slice(2)}`
  }
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return String(value)
  const mm = String(date.getMonth() + 1).padStart(2, '0')
  const dd = String(date.getDate()).padStart(2, '0')
  const yy = String(date.getFullYear()).slice(2)
  return `${mm}/${dd}/${yy}`
}

function formatContact(contact) {
  return String(contact || '').replace(/\s+/g, '')
}

function formatAddress(row) {
  const brgy = `Brgy. ${row.barangay}${row.purok ? `, Purok ${row.purok}` : ''}`
  return row.landmark ? `${row.landmark} · ${brgy}` : brgy
}

function daysOpen(row) {
  if (typeof row.days_open === 'number') return row.days_open
  if (!row.incident_date) return 0
  const start = new Date(`${String(row.incident_date).slice(0, 10)}T00:00:00`)
  const end = row.status === 2 && row.resolved_at ? new Date(row.resolved_at) : new Date()
  const diff = Math.floor((end.setHours(0, 0, 0, 0) - start.getTime()) / 86400000)
  return Math.max(0, diff)
}

function buildParams(extra = {}) {
  return {
    q: filters.q || undefined,
    type: filters.type,
    status: filters.status,
    barangay: filters.barangay,
    animal: filters.animal,
    from: filters.from || undefined,
    to: filters.to || undefined,
    limit: limit.value,
    ...extra,
  }
}

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const res = await incidentsApi.list(buildParams())
    rows.value = res.data || []
    const m = res.meta || {}
    meta.total = m.total ?? rows.value.length
    meta.total_all = m.total_all ?? meta.total
    meta.showing = m.showing ?? rows.value.length
    meta.has_more = Boolean(m.has_more)
    if (Array.isArray(m.animals) && m.animals.length > 0) {
      animalOptions.value = m.animals
    }
    if (!filtersOpen.value) {
      previewCount.value = meta.total
    }

    const c = m.counts || {}
    counts.total = c.total ?? meta.total
    counts.received = c.received ?? 0
    counts.in_progress = c.in_progress ?? 0
    counts.resolved = c.resolved ?? 0

    if (active.value) {
      const updated = rows.value.find((r) => r.id === active.value.id)
      if (updated) {
        active.value = updated
        editAction.value = updated.action_taken || ''
      }
    }
  } catch (err) {
    loadError.value = err?.response?.data?.message || err?.message || 'Unable to load reported incidents.'
  } finally {
    loading.value = false
  }
}

function reloadFromStart() {
  limit.value = 10
  load()
}

function debouncedReload() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    reloadFromStart()
  }, 220)
}

function clearSearch() {
  filters.q = ''
  reloadFromStart()
}

function selectStatus(status) {
  filters.status = status
  reloadFromStart()
}

function toggleFiltersPopover() {
  filtersOpen.value = !filtersOpen.value
  if (filtersOpen.value) {
    exportMenuOpen.value = false
    draftFilters.type = filters.type
    draftFilters.animal = filters.animal
    previewCount.value = meta.total
  }
}

async function refreshPreviewCount() {
  try {
    const res = await incidentsApi.list({
      q: filters.q || undefined,
      from: filters.from || undefined,
      to: filters.to || undefined,
      barangay: filters.barangay,
      status: filters.status,
      type: draftFilters.type,
      animal: draftFilters.animal,
      limit: 1,
    })
    previewCount.value = res.meta?.total ?? 0
  } catch {
    previewCount.value = meta.total
  }
}

function applyFilters() {
  filters.type = draftFilters.type
  filters.animal = draftFilters.animal
  filtersOpen.value = false
  reloadFromStart()
}

function resetFilters() {
  filters.q = ''
  filters.type = 'all'
  filters.status = 'all'
  filters.barangay = 'all'
  filters.animal = 'all'
  filters.from = ''
  filters.to = ''
  draftFilters.type = 'all'
  draftFilters.animal = 'all'
  filtersOpen.value = false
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

async function submitIncident() {
  if (!form.details.trim()) {
    ui.toast('Please describe what happened.', 'warning')
    return
  }
  saving.value = true
  try {
    await incidentsApi.create(form)
    addDialog.value = false
    Object.assign(form, {
      type_index: 0,
      animal: 'Dog',
      specific_details: '',
      barangay: 'Apokon',
      purok: '',
      reporter_name: '',
      contact: '',
      landmark: '',
      details: '',
    })
    ui.toast('Incident saved and pinned to map.')
    await load()
  } finally {
    saving.value = false
  }
}

function openDetail(row) {
  active.value = row
  editAction.value = row.action_taken || ''
  photoIndex.value = 0
  banPanelOpen.value = false
  banReason.value = 'Fake or prank'
  confirmDeleteOpen.value = false
}

function closeDetail() {
  active.value = null
  banPanelOpen.value = false
  confirmDeleteOpen.value = false
  photoModalOpen.value = false
}

async function updateActiveIncident(payload, toastMessage) {
  if (!active.value) return
  saving.value = true
  try {
    const res = await incidentsApi.update(active.value.id, payload)
    if (res?.data) {
      active.value = res.data
      editAction.value = res.data.action_taken || ''
    }
    ui.toast(toastMessage)
    await load()
  } finally {
    saving.value = false
  }
}

function advanceStatus() {
  if (!active.value) return
  const nextStatus = active.value.status === 0 ? 1 : active.value.status === 1 ? 2 : 0
  const label = statusLabel(nextStatus)
  updateActiveIncident({ status: nextStatus, action_taken: editAction.value }, `Incident marked as ${label}.`)
}

function markAlreadyReported() {
  if (!active.value) return
  const note = editAction.value.trim() || 'Already reported (duplicate)'
  updateActiveIncident({ status: 2, action_taken: note }, 'Incident marked as already reported.')
}

function saveActionNote() {
  updateActiveIncident({ action_taken: editAction.value }, 'Field note saved.')
}

async function submitBanToggle() {
  if (!active.value) return
  banSaving.value = true
  try {
    const res = await incidentsApi.toggleBan(active.value.id, {
      duration: banDuration.value,
      reason: banReason.value || 'Flagged from Reported Incidents',
    })
    active.value = { ...active.value, reporter_banned: Boolean(res.banned) }
    banPanelOpen.value = false
    banReason.value = 'Fake or prank'
    ui.toast(res.banned ? `${active.value.reporter_name} banned.` : `Ban lifted for ${active.value.reporter_name}.`)
    await load()
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Unable to update reporter ban.', 'negative')
  } finally {
    banSaving.value = false
  }
}

async function deleteIncident(row) {
  saving.value = true
  try {
    await incidentsApi.remove(row.id)
    closeDetail()
    ui.toast('Incident deleted.')
    await load()
  } finally {
    saving.value = false
  }
}

function viewOnMap(row) {
  ui.focusIncidentId = row.id
  router.push('/heat-map')
}

function clearLandscapePrintStyle() {
  if (landscapeStyleEl && landscapeStyleEl.parentNode) {
    landscapeStyleEl.parentNode.removeChild(landscapeStyleEl)
    landscapeStyleEl = null
  }
}

async function printPage(landscape = false) {
  printing.value = true
  try {
    const res = await incidentsApi.list(buildParams({ limit: 'all' }))
    printData.value = res.data || rows.value
    clearLandscapePrintStyle()
    landscapeStyleEl = document.createElement('style')
    landscapeStyleEl.textContent = `@page { size: ${landscape ? 'landscape' : 'portrait'}; margin: 10mm; }`
    document.head.appendChild(landscapeStyleEl)
    await nextTick()
    window.print()
  } catch {
    printData.value = rows.value
    await nextTick()
    window.print()
  } finally {
    printing.value = false
  }
}

async function handleExportXlsx() {
  exportMenuOpen.value = false
  try {
    const blob = await incidentsApi.exportFile(buildParams({ limit: 'all', format: 'xlsx' }))
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `tagum-vet-incidents-${new Date().toISOString().slice(0, 10)}.xlsx`
    link.click()
    URL.revokeObjectURL(url)
  } catch {
    ui.toast('Unable to export Excel file right now.', 'negative')
  }
}

async function handleExportPdf() {
  exportMenuOpen.value = false
  await printPage(true)
}

async function handleExportCsv() {
  exportMenuOpen.value = false
  try {
    const blob = await incidentsApi.exportFile(buildParams({ limit: 'all', format: 'csv' }))
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `tagum-vet-incidents-${new Date().toISOString().slice(0, 10)}.csv`
    link.click()
    URL.revokeObjectURL(url)
  } catch {
    ui.toast('Unable to export CSV right now.', 'negative')
  }
}

function onOutsideClick(e) {
  if (exportWrap.value && !exportWrap.value.contains(e.target)) {
    exportMenuOpen.value = false
  }
  if (filtersOpen.value && actionsWrap.value && !actionsWrap.value.contains(e.target)) {
    filtersOpen.value = false
  }
}

function prevPhoto() {
  photoIndex.value = (photoIndex.value - 1 + photoSlots.value) % photoSlots.value
}

function nextPhoto() {
  photoIndex.value = (photoIndex.value + 1) % photoSlots.value
}

function onKeyDown(e) {
  if (photoModalOpen.value) {
    if (e.key === 'Escape') {
      photoModalOpen.value = false
    } else if (e.key === 'ArrowLeft') {
      prevPhoto()
    } else if (e.key === 'ArrowRight') {
      nextPhoto()
    }
    return
  }
  if (e.key === 'Escape' && filtersOpen.value) {
    filtersOpen.value = false
    return
  }
  if (e.key === 'Escape' && active.value) {
    closeDetail()
  }
}

onMounted(() => {
  load()
  document.addEventListener('click', onOutsideClick)
  document.addEventListener('keydown', onKeyDown)
  window.addEventListener('afterprint', clearLandscapePrintStyle)
})

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
  clearLandscapePrintStyle()
  document.removeEventListener('click', onOutsideClick)
  document.removeEventListener('keydown', onKeyDown)
  window.removeEventListener('afterprint', clearLandscapePrintStyle)
})
</script>

<style scoped>
.incidents-page {
  --inc-green: #136c3a;
  --inc-green-dark: #0e5230;
  --inc-ink: #17261d;
  --inc-mut: #66756c;
  --inc-line: #dce5df;
  display: flex;
  flex-direction: column;
  height: calc(var(--vrms-vh, 100vh) - 34px);
  min-height: 480px;
  color: var(--inc-ink);
  font-family: Figtree, Poppins, system-ui, sans-serif;
}

.inc-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px 20px;
  margin-bottom: 10px;
}

.inc-title-bar {
  width: 28px;
  height: 3px;
  border-radius: 99px;
  background: #8b5cf6;
  margin-bottom: 5px;
}

.inc-head h1 {
  margin: 0;
  font-size: 28px;
  font-weight: 800;
  line-height: 1.08;
  letter-spacing: -0.025em;
  color: var(--inc-green);
}

.inc-sub {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--inc-mut);
}

.inc-actions {
  position: relative;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding-top: 6px;
}

/* Filters Popover */
.inc-filter-popover {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: min(350px, 92vw);
  background: #fff;
  border: 1px solid var(--inc-line);
  border-radius: 16px;
  box-shadow: 0 18px 44px rgba(16, 40, 28, 0.18);
  padding: 18px 20px;
  z-index: 60;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.fp-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.fp-head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  color: var(--inc-green);
  line-height: 1.2;
}

.fp-head p {
  margin: 2px 0 0;
  font-size: 11.5px;
  color: var(--inc-mut);
}

.fp-close {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  border: 0;
  background: transparent;
  color: var(--inc-mut);
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
}

.fp-close:hover {
  background: #eef5f0;
  color: var(--inc-ink);
}

.fp-section {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.fp-label {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--inc-mut);
}

.fp-select {
  width: 100%;
  height: 40px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid #d5e0d9;
  background: #fff;
  font: 500 13px/1.2 Figtree, Poppins, system-ui, sans-serif;
  color: var(--inc-ink);
  cursor: pointer;
}

.fp-select:focus {
  outline: none;
  border-color: var(--inc-green);
}

.fp-footer {
  display: grid;
  grid-template-columns: 0.85fr 1.35fr;
  gap: 10px;
  padding-top: 2px;
}

.fp-reset {
  height: 38px;
  border-radius: 10px;
  border: 1px solid #d5e0d9;
  background: #fff;
  color: var(--inc-ink);
  font: 600 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.fp-reset:hover {
  background: #f8fbf9;
  border-color: #9dc2ab;
}

.fp-apply {
  height: 38px;
  border-radius: 10px;
  border: 1px solid var(--inc-green);
  background: var(--inc-green);
  color: #fff;
  font: 700 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.fp-apply:hover {
  background: var(--inc-green-dark);
}

.inc-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 38px;
  padding: 0 14px;
  border-radius: 10px;
  font: 600 13px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease;
  white-space: nowrap;
}

.inc-btn--outline {
  background: #fff;
  border: 1px solid #d5e0d9;
  color: var(--inc-ink);
}

.inc-btn--outline:hover {
  border-color: #9dc2ab;
  background: #f8fbf9;
}

.inc-btn--outline.is-active {
  border-color: var(--inc-green);
  background: #e8f4ec;
  color: var(--inc-green);
}

.inc-btn--primary {
  background: var(--inc-green);
  border: 1px solid var(--inc-green);
  color: #fff;
  padding: 0 16px;
}

.inc-btn--primary:hover {
  background: var(--inc-green-dark);
}

.inc-btn--primary:disabled,
.inc-btn--outline:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.inc-btn--ghost {
  background: transparent;
  border: 1px solid transparent;
  color: var(--inc-mut);
}

.inc-btn--ghost:hover {
  color: var(--inc-ink);
  background: rgba(19, 108, 58, 0.06);
}

.inc-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--inc-green);
}

.inc-caret {
  font-size: 11px;
  opacity: 0.75;
}

.inc-export-wrap {
  position: relative;
}

.inc-dropdown {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  width: 270px;
  background: #fff;
  border: 1px solid var(--inc-line);
  border-radius: 14px;
  box-shadow: 0 14px 34px rgba(16, 40, 28, 0.16);
  padding: 8px;
  z-index: 40;
  display: grid;
  gap: 4px;
}

.inc-drop-item {
  border: 0;
  background: transparent;
  text-align: left;
  padding: 10px 12px;
  border-radius: 10px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.inc-drop-item strong {
  font: 700 13px/1.25 Figtree, Poppins, system-ui, sans-serif;
  color: var(--inc-ink);
}

.inc-drop-item small {
  font: 400 11.5px/1.25 Figtree, Poppins, system-ui, sans-serif;
  color: var(--inc-mut);
}

.inc-drop-item:hover {
  background: #eef7f1;
}

.inc-drop-item:hover strong {
  color: var(--inc-green);
}

/* 4 KPI Cards */
.inc-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 10px;
}

.inc-kpi {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
  text-align: left;
  min-height: 68px;
  padding: 10px 16px;
  border-radius: 14px;
  border: 1px solid var(--inc-line);
  background: #fff;
  box-shadow: 0 1px 4px rgba(15, 90, 44, 0.04);
  cursor: pointer;
  overflow: hidden;
  transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
}

.inc-kpi::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 4px;
  background: transparent;
}

.inc-kpi--received::before { background: #1e3a8a; }
.inc-kpi--progress::before { background: #d97706; }
.inc-kpi--resolved::before { background: #136c3a; }

.inc-kpi span {
  font-size: 12px;
  font-weight: 600;
  color: #46574d;
  line-height: 1.25;
}

.inc-kpi strong {
  margin-top: 2px;
  font-size: 24px;
  font-weight: 800;
  line-height: 1.05;
  color: #14231a;
  font-variant-numeric: tabular-nums;
}

.inc-kpi:hover {
  border-color: #9dc2ab;
}

.inc-kpi.active {
  background: #e9f5ed;
  border: 1.5px solid #136c3a;
  box-shadow: 0 2px 10px rgba(19, 108, 58, 0.08);
}

.inc-kpi--total.active::before {
  background: transparent;
}

/* Search & Date Toolbar */
.inc-toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
}

.inc-search {
  flex: 1 1 360px;
  display: flex;
  align-items: center;
  gap: 10px;
  height: 44px;
  padding: 0 14px;
  border-radius: 12px;
  border: 1px solid var(--inc-line);
  background: #fff;
}

.inc-search:focus-within {
  border-color: var(--inc-green);
}

.inc-search svg {
  width: 17px;
  height: 17px;
  flex: none;
  fill: none;
  stroke: #7b8c82;
  stroke-width: 1.8;
  stroke-linecap: round;
}

.inc-search input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: none;
  background: transparent;
  font: 500 13px/1.3 Figtree, Poppins, system-ui, sans-serif;
  color: var(--inc-ink);
}

.inc-search input::placeholder {
  color: #7c8b82;
}

.inc-clear-q {
  border: 0;
  background: #eef2ef;
  color: #46574d;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  font-size: 15px;
  line-height: 1;
  cursor: pointer;
}

.inc-dates {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 44px;
  padding: 0 14px;
  border-radius: 12px;
  border: 1px solid var(--inc-line);
  background: #fff;
  font-size: 12.5px;
  color: var(--inc-mut);
}

.inc-date-lbl {
  font-weight: 500;
}

.inc-date-sep {
  color: #8a998f;
}

.inc-dates input[type='date'] {
  border: 0;
  outline: none;
  background: transparent;
  font: 500 12.5px/1.2 Figtree, Poppins, system-ui, sans-serif;
  color: var(--inc-ink);
  cursor: pointer;
}

.inc-count-bar {
  margin: 8px 0 6px;
  font-size: 12.5px;
  color: var(--inc-mut);
}

.inc-count-bar b {
  color: var(--inc-ink);
  font-weight: 700;
}

.inc-error {
  margin-bottom: 8px;
  padding: 10px 14px;
  border: 1px solid #f0c3bf;
  border-radius: 10px;
  background: #fdecea;
  color: #8f1a13;
  font-size: 13px;
}

/* Table Card */
.inc-table-card {
  flex: 1 1 0%;
  min-height: 170px;
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid var(--inc-line);
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 90, 44, 0.04);
}

.inc-table-scroll {
  flex: 1 1 0%;
  min-height: 0;
  overflow: auto;
  scrollbar-width: thin;
  scrollbar-color: #9bb1a3 #eef3ef;
}

.inc-table-scroll::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.inc-table-scroll::-webkit-scrollbar-track {
  background: #eef3ef;
}

.inc-table-scroll::-webkit-scrollbar-thumb {
  background: #9bb1a3;
  border-radius: 99px;
}

.inc-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.inc-table thead th {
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
  padding: 10px 14px;
  border-bottom: 1px solid #d1e2d7;
  white-space: nowrap;
}

.inc-table tbody td {
  padding: 9px 14px;
  border-bottom: 1px solid #edf2ee;
  vertical-align: middle;
  color: #1f2d25;
}

.inc-row {
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.inc-row:hover,
.inc-row.is-selected {
  background: #f2f9f5;
}

.inc-row:focus-visible {
  outline: 2px solid var(--inc-green);
  outline-offset: -2px;
}

.inc-table tbody tr:last-child td {
  border-bottom: 0;
}

.col-no {
  width: 54px;
  color: var(--inc-mut);
  font-variant-numeric: tabular-nums;
}

.col-date {
  width: 96px;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.col-incno {
  width: 132px;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.inc-rep-name {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
  color: #14231a;
  line-height: 1.25;
}

.inc-ban-tag {
  display: inline-block;
  padding: 1px 6px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 700;
  background: #fdecea;
  color: #b4231a;
}

.inc-rep-contact {
  font-size: 11.5px;
  color: var(--inc-mut);
  margin-top: 2px;
  font-variant-numeric: tabular-nums;
}

.inc-type-main {
  font-weight: 700;
  color: #14231a;
  line-height: 1.25;
}

.inc-type-sub {
  font-size: 11.5px;
  color: var(--inc-mut);
  margin-top: 2px;
}

.col-days {
  width: 96px;
  white-space: nowrap;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.col-days .is-overdue {
  color: #b4231a;
  font-weight: 700;
}

.col-status {
  width: 120px;
  white-space: nowrap;
}

.inc-status {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 11px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
}

.inc-status.is-received {
  background: #eef2f7;
  color: #334155;
}

.inc-status.is-progress {
  background: #fef3c7;
  color: #92400e;
}

.inc-status.is-resolved {
  background: #dcfce7;
  color: #166534;
}

.inc-empty {
  text-align: center;
  padding: 42px 16px !important;
  color: var(--inc-mut);
}

/* Footer */
.inc-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 10px;
  flex: none;
}

.inc-footer-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.inc-showing {
  font-size: 12.5px;
  color: var(--inc-mut);
}

.inc-showing b {
  color: var(--inc-ink);
  font-weight: 700;
}

/* Right Slide-Over Drawer */
.inc-drawer-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2200;
  background: rgba(16, 40, 28, 0.28);
  display: flex;
  justify-content: flex-end;
}

.inc-drawer {
  width: min(460px, 100vw);
  height: 100%;
  background: #fff;
  box-shadow: -8px 0 32px rgba(16, 40, 28, 0.18);
  display: flex;
  flex-direction: column;
  animation: slideInDrawer 0.18s ease-out;
}

@keyframes slideInDrawer {
  from { transform: translateX(24px); opacity: 0.7; }
  to { transform: translateX(0); opacity: 1; }
}

.drw-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 18px 20px 14px;
  border-bottom: 1px solid #edf2ee;
}

.drw-head h2 {
  margin: 0;
  font-size: 20px;
  font-weight: 800;
  line-height: 1.2;
  color: var(--inc-green);
}

.drw-head p {
  margin: 3px 0 0;
  font-size: 12px;
  color: var(--inc-mut);
}

.drw-head-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.drw-map-btn {
  height: 32px;
  padding: 0 12px;
  border-radius: 8px;
  border: 1px solid #d5e0d9;
  background: #fff;
  color: var(--inc-ink);
  font: 600 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-map-btn:hover {
  border-color: var(--inc-green);
  color: var(--inc-green);
}

.drw-close {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 0;
  background: transparent;
  color: #66756c;
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
}

.drw-close:hover {
  background: #eef5f0;
  color: var(--inc-ink);
}

.drw-body {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  padding: 16px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.drw-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.drw-field label,
.drw-sec-lbl {
  display: block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #7c8b82;
  margin-bottom: 3px;
}

.drw-field > div {
  font-size: 13.5px;
  font-weight: 600;
  color: #14231a;
  line-height: 1.35;
}

.drw-section {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.drw-photo-box {
  position: relative;
  height: 176px;
  border-radius: 14px;
  background: #ebf3ee;
  border: 1px solid #dce5df;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.drw-expand-btn {
  position: absolute;
  top: 10px;
  right: 10px;
  z-index: 2;
  border: 0;
  border-radius: 999px;
  background: rgba(23, 38, 29, 0.72);
  color: #fff;
  padding: 5px 11px;
  font: 600 11px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-expand-btn:hover {
  background: rgba(23, 38, 29, 0.9);
}

.drw-photo-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.drw-photo-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #5b7264;
  text-align: center;
  padding: 16px;
}

.drw-photo-placeholder.is-large {
  min-height: 280px;
  background: #ebf3ee;
  border-radius: 14px;
}

.drw-photo-placeholder svg {
  width: 58px;
  height: 58px;
  fill: #bdd5c6;
}

.drw-photo-placeholder span {
  font-size: 12.5px;
  font-weight: 600;
}

.drw-photo-placeholder small {
  font-size: 11.5px;
  color: #7c8b82;
}

.drw-dots {
  display: flex;
  justify-content: center;
  gap: 6px;
}

.drw-dot {
  width: 7px;
  height: 7px;
  border-radius: 99px;
  border: 0;
  padding: 0;
  background: #cdd9d1;
  cursor: pointer;
  transition: width 0.15s ease, background-color 0.15s ease;
}

.drw-dot.active {
  width: 18px;
  background: var(--inc-green);
}

/* Progress Timeline */
.drw-timeline {
  list-style: none;
  margin: 0;
  padding: 2px 0;
  display: grid;
  gap: 12px;
  position: relative;
}

.drw-timeline::before {
  content: '';
  position: absolute;
  left: 5px;
  top: 8px;
  bottom: 18px;
  width: 2px;
  background: #e0e8e3;
}

.drw-timeline li {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  position: relative;
  z-index: 1;
}

.tl-dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: #cfd9d2;
  margin-top: 3px;
  flex: none;
}

.drw-timeline li.is-done .tl-dot {
  background: #1f9d55;
  box-shadow: 0 0 0 3px #dff3e7;
}

.drw-timeline li strong {
  display: block;
  font-size: 13px;
  font-weight: 700;
  color: #7c8b82;
  line-height: 1.25;
}

.drw-timeline li.is-done strong {
  color: #14231a;
}

.drw-timeline li small {
  display: block;
  font-size: 11.5px;
  color: #8a998f;
}

.drw-note-box {
  margin-top: 4px;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.drw-note-box label {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: #7c8b82;
}

.drw-note-box textarea {
  width: 100%;
  border: 1px solid #d5e0d9;
  border-radius: 10px;
  padding: 8px 10px;
  font: 500 12.5px/1.4 Figtree, Poppins, system-ui, sans-serif;
  color: var(--inc-ink);
  resize: vertical;
}

.drw-note-box textarea:focus {
  outline: none;
  border-color: var(--inc-green);
}

.drw-note-save {
  display: flex;
  justify-content: flex-end;
}

/* Ban Card */
.drw-ban-card {
  border: 1px solid var(--inc-line);
  border-radius: 12px;
  background: #fff;
  overflow: hidden;
}

.drw-ban-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
}

.drw-ban-top strong {
  display: block;
  font-size: 13px;
  font-weight: 700;
  color: #14231a;
}

.drw-ban-top p {
  margin: 2px 0 0;
  font-size: 11.5px;
  line-height: 1.35;
  color: var(--inc-mut);
}

.drw-ban-btn {
  flex: none;
  height: 32px;
  padding: 0 14px;
  border-radius: 8px;
  border: 1px solid #f0c3bf;
  background: #fff;
  color: #b4231a;
  font: 600 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-ban-btn:hover:not(:disabled) {
  background: #fdecea;
}

.drw-ban-btn.is-lift {
  border-color: #9dc2ab;
  color: var(--inc-green);
}

.drw-ban-btn.is-lift:hover:not(:disabled) {
  background: #e8f4ec;
}

.drw-ban-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.drw-ban-form {
  padding: 12px 14px;
  border-top: 1px solid #e7eeea;
  background: #fff8f7;
  display: grid;
  gap: 8px;
}

.drw-ban-question {
  margin: 0;
  font-size: 12px;
  line-height: 1.4;
  color: var(--inc-ink);
}

.drw-ban-question strong {
  font-weight: 700;
}

.drw-ban-durations {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.drw-dur-pill {
  border: 1px solid #d5e0d9;
  background: #fff;
  color: var(--inc-ink);
  border-radius: 999px;
  padding: 5px 10px;
  font: 600 11.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-dur-pill.active {
  border-color: var(--inc-green);
  background: var(--inc-green);
  color: #fff;
}

.drw-ban-expiry {
  margin: 0;
  font-size: 11.5px;
  line-height: 1.35;
  color: var(--inc-mut);
}

.drw-ban-reason-label {
  font-size: 12px;
  color: var(--inc-ink);
}

.drw-ban-reasons {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.drw-ban-reason-option {
  min-height: 30px;
  padding: 5px 11px;
  border: 1px solid #d5e0d9;
  border-radius: 999px;
  background: #fff;
  color: var(--inc-ink);
  font: 500 11.5px/1.2 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-ban-reason-option:hover {
  border-color: #9dc2ab;
}

.drw-ban-reason-option.active {
  border-color: var(--inc-green);
  background: var(--inc-green);
  color: #fff;
}

.drw-ban-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.drw-ban-cancel {
  height: 36px;
  padding: 0 14px;
  border: 1px solid #d5e0d9;
  border-radius: 8px;
  background: #fff;
  color: var(--inc-ink);
  font: 600 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-ban-cancel:hover {
  background: #f5faf7;
}

.drw-ban-confirm {
  height: 36px;
  padding: 0 14px;
  border-radius: 8px;
  border: 0;
  background: #b4231a;
  color: #fff;
  font: 600 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

/* Drawer Footer */
.drw-footer {
  padding: 12px 20px 16px;
  border-top: 1px solid #edf2ee;
  background: #fff;
  display: grid;
  gap: 8px;
}

.drw-footer-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.drw-primary-btn {
  height: 40px;
  border-radius: 10px;
  border: 1px solid var(--inc-green);
  background: var(--inc-green);
  color: #fff;
  font: 700 13px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-primary-btn:hover:not(:disabled) {
  background: var(--inc-green-dark);
}

.drw-secondary-btn {
  height: 40px;
  border-radius: 10px;
  border: 1px solid #d5e0d9;
  background: #fff;
  color: var(--inc-ink);
  font: 600 13px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.drw-secondary-btn:hover:not(:disabled) {
  background: #f5faf7;
  border-color: #9dc2ab;
}

.drw-primary-btn:disabled,
.drw-secondary-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.drw-delete-btn {
  height: 38px;
  border-radius: 10px;
  border: 1px solid #f2d0cd;
  background: #fff;
  color: #b4231a;
  font: 600 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
}

.drw-delete-btn svg {
  width: 14px;
  height: 14px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.6;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.drw-delete-btn:hover:not(:disabled) {
  background: #fdecea;
}

.drw-delete-confirm {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 6px 10px;
  border-radius: 10px;
  border: 1px solid #f0c3bf;
  background: #fdecea;
  font-size: 12px;
  font-weight: 600;
  color: #8f1a13;
}

.drw-delete-confirm > div {
  display: flex;
  align-items: center;
  gap: 6px;
}

.drw-delete-yes {
  height: 30px;
  padding: 0 12px;
  border-radius: 8px;
  border: 0;
  background: #b4231a;
  color: #fff;
  font: 700 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

/* Expanded Photo Lightbox */
.inc-lightbox-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2600;
  background: rgba(14, 24, 18, 0.72);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}

.lb-shell {
  width: min(860px, 100%);
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.lb-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 0 2px;
}

.lb-caption {
  font-size: 13px;
  font-weight: 600;
  color: #f4f7f5;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.45);
}

.lb-close {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 0;
  background: #fff;
  color: #17261d;
  font-size: 20px;
  line-height: 1;
  display: grid;
  place-items: center;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}

.lb-close:hover {
  background: #eef5f0;
}

.lb-frame {
  background: #0d1410;
  border-radius: 16px;
  padding: 18px 0;
  box-shadow: 0 20px 56px rgba(0, 0, 0, 0.45);
  overflow: hidden;
}

.lb-stage {
  position: relative;
  height: min(500px, 62vh);
  background: #f5f7f6;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.lb-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.lb-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 14px;
  color: #66756c;
  text-align: center;
  padding: 24px;
}

.lb-placeholder svg {
  width: 196px;
  height: 196px;
  fill: #c1dbca;
}

.lb-placeholder span {
  font-size: 26px;
  font-weight: 500;
  color: #63756a;
  letter-spacing: -0.01em;
}

.lb-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid #e0e8e3;
  background: rgba(255, 255, 255, 0.94);
  color: #46574d;
  font-size: 20px;
  line-height: 1;
  display: grid;
  place-items: center;
  padding-bottom: 2px;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(16, 40, 28, 0.14);
  z-index: 2;
}

.lb-nav:hover {
  background: #fff;
  color: var(--inc-green);
}

.lb-prev {
  left: 16px;
}

.lb-next {
  right: 16px;
}

.lb-thumbs {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding-top: 2px;
}

.lb-thumb {
  width: 74px;
  height: 46px;
  border-radius: 8px;
  border: 2px solid transparent;
  background: rgba(235, 241, 237, 0.62);
  padding: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  cursor: pointer;
  transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.12s ease;
}

.lb-thumb:hover {
  background: rgba(244, 248, 245, 0.85);
}

.lb-thumb.active {
  background: #fff;
  border-color: #16a34a;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.22);
}

.lb-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 4px;
}

.lb-thumb svg {
  width: 24px;
  height: 24px;
  fill: #98b0a1;
}

/* Official Paper Print Sheet */
.inc-print-only {
  display: none;
}

@media (max-width: 1100px), (max-height: 540px) {
  .incidents-page {
    height: auto;
    min-height: 0;
  }

  .inc-table-card {
    flex: none;
    max-height: 480px;
  }
}

@media (max-width: 1100px) {
  .inc-kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .inc-head h1 {
    font-size: 26px;
  }

  .inc-kpis {
    grid-template-columns: 1fr;
  }

  .inc-dates {
    width: 100%;
    justify-content: space-between;
  }
}
</style>

<style>
@media print {
  .vrms-fit,
  .vrms-shell,
  .vrms-row,
  .ct,
  .ct.ct-incidents,
  .incidents-page {
    position: static !important;
    inset: auto !important;
    width: auto !important;
    height: auto !important;
    min-height: 0 !important;
    transform: none !important;
    overflow: visible !important;
    background: #fff !important;
    padding: 0 !important;
    margin: 0 !important;
    display: block !important;
  }

  .sb,
  .no-print {
    display: none !important;
  }

  .inc-print-only {
    display: block !important;
    color: #17261d;
    font-family: Figtree, Poppins, system-ui, sans-serif;
  }

  .inc-print-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
  }

  .inc-print-logo {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    flex: none;
  }

  .inc-print-rep {
    font-size: 9.5px;
    font-weight: 600;
    color: #36453c;
    line-height: 1.2;
  }

  .inc-print-off {
    font-size: 10.5px;
    font-weight: 700;
    color: #14231a;
    line-height: 1.25;
  }

  .inc-print-title {
    margin: 1px 0 2px;
    font-size: 17px;
    font-weight: 800;
    color: #136c3a;
    line-height: 1.15;
  }

  .inc-print-meta {
    font-size: 9px;
    color: #66756c;
  }

  .inc-print-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    font-size: 8.5px;
  }

  .inc-print-table thead {
    display: table-header-group;
  }

  .inc-print-table tr {
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .inc-print-table th {
    background: #e4f0e8 !important;
    color: #175231 !important;
    text-align: left;
    font-size: 7.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 5px 6px;
    border: 1px solid #c9dad0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .inc-print-table th:nth-child(1) { width: 4.5%; }
  .inc-print-table th:nth-child(2) { width: 8.5%; }
  .inc-print-table th:nth-child(3) { width: 11.5%; }
  .inc-print-table th:nth-child(4) { width: 15.5%; }
  .inc-print-table th:nth-child(5) { width: 21%; }
  .inc-print-table th:nth-child(6) { width: 15.5%; }
  .inc-print-table th:nth-child(7) { width: 8%; }
  .inc-print-table th:nth-child(8) { width: 9.5%; }
  .inc-print-table th:nth-child(9) { width: 6%; }

  .inc-print-table td {
    padding: 5px 6px;
    border: 1px solid #d5e0d9;
    vertical-align: middle;
    line-height: 1.25;
    word-wrap: break-word;
    overflow-wrap: break-word;
  }

  .inc-print-table td div {
    font-size: 8px;
    color: #56655c;
  }
}
</style>
