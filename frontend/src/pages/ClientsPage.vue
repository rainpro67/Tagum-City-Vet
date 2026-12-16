<template>
  <q-page class="clients-page" :class="{ 'is-list-view': !selectedClient }">
    <!-- ── CLIENT DETAIL VIEW (Image 2) ──────────────────────────────────── -->
    <template v-if="selectedClient">
      <button type="button" class="cl-back-link" @click="closeClientDetail">
        ← Client Records
      </button>

      <header class="cl-head cl-detail-head">
        <div class="cd-title-wrap">
          <div class="cd-avatar-box" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="8.5" />
              <circle cx="9.2" cy="10.2" r="0.9" fill="currentColor" stroke="none" />
              <circle cx="14.8" cy="10.2" r="0.9" fill="currentColor" stroke="none" />
              <path d="M9 14.3c.8 1 1.8 1.5 3 1.5s2.2-.5 3-1.5" />
            </svg>
          </div>
          <div>
            <div class="cd-name-row">
              <h1>{{ selectedClient.name }}</h1>
              <span class="cl-status-pill" :class="clientStatusClass(selectedClient.status)">
                {{ selectedClient.status || 'Active' }}
              </span>
            </div>
            <p class="cd-sub">Client information · {{ selectedClient.client_code }}</p>
          </div>
        </div>

        <div class="cl-actions">
          <button type="button" class="cl-btn cl-btn-outline" @click="openEditClient">
            ✎ Edit
          </button>
          <button type="button" class="cl-btn cl-btn-primary" @click="closeClientDetail">
            Back to records
          </button>
        </div>
      </header>

      <!-- 2-Column Client Info Summary Card -->
      <section class="cd-summary-card">
        <div class="cd-summary-cell">
          <span class="cd-label">CLIENT ID</span>
          <strong class="cd-val">{{ selectedClient.client_code }}</strong>
        </div>
        <div class="cd-summary-cell">
          <span class="cd-label">FULL NAME</span>
          <strong class="cd-val">{{ selectedClient.name }}</strong>
        </div>

        <div class="cd-summary-cell">
          <span class="cd-label">CONTACT NO.</span>
          <strong class="cd-val">{{ selectedClient.contact || '—' }}</strong>
        </div>
        <div class="cd-summary-cell">
          <span class="cd-label">DATE REGISTERED</span>
          <strong class="cd-val">{{ formatDashDate(selectedClient.registered_at || selectedClient.created_at) }}</strong>
        </div>

        <div class="cd-summary-cell cd-span-2">
          <span class="cd-label">ADDRESS</span>
          <strong class="cd-val">{{ selectedClient.address || selectedClient.barangay || '—' }}</strong>
        </div>
      </section>

      <!-- Animals / Reports / Pending Documents Section -->
      <template v-if="detailSection === 'reports'">
        <section class="cd-animals-bar">
          <div>
            <h2>Reports of {{ selectedClient.name }}</h2>
            <p>{{ clientReportItems.length }} {{ clientReportItems.length === 1 ? 'report' : 'reports' }} · select a report to see its details</p>
          </div>

          <div class="cd-animals-actions">
            <button type="button" class="cl-btn cl-btn-danger cl-btn-sm" @click="detailSection = 'reports'">
              📄 Reports
            </button>
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="openPendingSection">
              ▤ Pending documents
              <span class="cd-badge-count">{{ pendingAnimals.length }}</span>
            </button>
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="detailSection = 'animals'">
              Back to animals
            </button>
          </div>
        </section>

        <section class="cd-reports-list">
          <div v-if="!clientReportItems.length" class="cd-cat-empty">
            No incident reports filed by {{ selectedClient.name }}.
          </div>
          <div
            v-for="rep in clientReportItems"
            :key="rep.id"
            class="cd-report-card"
            :class="{ 'is-open': expandedReportId === rep.id }"
          >
            <button type="button" class="cd-report-trigger" @click="toggleReport(rep.id)">
              <div class="cd-report-left">
                <span class="cd-report-avatar">{{ initialLetter(reportDisplayTitle(rep)) }}</span>
                <div>
                  <strong>{{ reportDisplayTitle(rep) }}</strong>
                  <span>{{ formatShortDate(rep.incident_date || rep.created_at) }}</span>
                </div>
              </div>
              <div class="cd-report-right">
                <span class="cd-rep-pill" :class="reportPillClass(rep)">
                  {{ reportDisplayStatus(rep) }}
                </span>
                <span class="cd-rep-chev" :class="{ 'is-rotated': expandedReportId === rep.id }">⌄</span>
              </div>
            </button>
            <div v-if="expandedReportId === rep.id" class="cd-report-body">
              Reported by {{ rep.reporter_name || selectedClient.name }} · {{ rep.location_text || rep.barangay || selectedClient.address || 'Tagum City' }}. Status: {{ reportDisplayStatus(rep) }}.
              <span v-if="rep.description"> — {{ rep.description }}</span>
            </div>
          </div>
        </section>
      </template>

      <template v-else-if="detailSection === 'pending'">
        <section class="cd-animals-bar">
          <div>
            <h2>Pending Documents of {{ selectedClient.name }}</h2>
            <p>Select a category to see its pending documents</p>
          </div>

          <div class="cd-animals-actions">
            <button type="button" class="cl-btn cl-btn-danger cl-btn-sm" @click="detailSection = 'reports'">
              📄 Reports
            </button>
            <button type="button" class="cl-btn cl-btn-primary cl-btn-sm" @click="detailSection = 'pending'">
              ▤ Pending documents
              <span class="cd-badge-count">{{ pendingAnimals.length }}</span>
            </button>
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="detailSection = 'animals'">
              Back to animals
            </button>
          </div>
        </section>

        <section class="cd-categories">
          <div v-if="!pendingAnimals.length" class="cd-cat-empty">
            No pending documents awaiting approval for {{ selectedClient.name }}.
          </div>

          <template v-else>
            <!-- Pending Pet Category -->
            <div v-if="pendingPets.length" class="cd-pend-cat-wrap">
              <button type="button" class="cd-pend-cat-head" @click="pendingCatOpen.pet = !pendingCatOpen.pet">
                <div class="cd-cat-left">
                  <div class="cd-cat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                      <ellipse cx="6.2" cy="11.2" rx="1.7" ry="2.2" />
                      <ellipse cx="9.8" cy="6.8" rx="1.7" ry="2.2" />
                      <ellipse cx="14.2" cy="6.8" rx="1.7" ry="2.2" />
                      <ellipse cx="17.8" cy="11.2" rx="1.7" ry="2.2" />
                      <path d="M12 11.5c-2.6 0-4.8 2.7-4.8 4.9 0 1.5 1.1 2.3 2.4 2.3.9 0 1.5-.4 2.4-.4s1.5.4 2.4.4c1.3 0 2.4-.8 2.4-2.3 0-2.2-2.2-4.9-4.8-4.9z" />
                    </svg>
                  </div>
                  <div>
                    <strong>Pet</strong>
                    <span>{{ pendingPets.length }} pending {{ pendingPets.length === 1 ? 'document' : 'documents' }}</span>
                  </div>
                </div>
                <span class="cd-rep-chev" :class="{ 'is-rotated': pendingCatOpen.pet }">⌄</span>
              </button>

              <div v-if="pendingCatOpen.pet" class="cd-pend-cards">
                <div v-for="pa in pendingPets" :key="pa.id" class="cd-pend-animal-box">
                  <div class="cd-pend-animal-top">
                    <div class="cd-pend-animal-left">
                      <div class="cd-animal-thumb">
                        <img v-if="pa.photo_url" :src="pa.photo_url" :alt="pa.name" />
                        <span v-else>{{ initialLetter(pa.name) }}</span>
                      </div>
                      <div>
                        <div class="cd-animal-title">
                          <strong>{{ pa.name }}</strong>
                          <span class="cd-pend-amber">1 pending</span>
                        </div>
                        <div class="cd-animal-meta">{{ pa.species }} · {{ pa.breed || 'Native' }} · Pet</div>
                      </div>
                    </div>
                    <span class="cd-uptodate-pill">Up to date</span>
                  </div>

                  <div class="cd-doc-row">
                    <div class="cd-doc-left">
                      <div class="cd-doc-ico" aria-hidden="true">📘</div>
                      <div>
                        <div class="cd-animal-title">
                          <strong>Pet health booklet</strong>
                          <span class="cd-pend-amber">Pending approval</span>
                        </div>
                        <div class="cd-animal-meta">
                          Vaccination record · Pet information · Belongs to {{ pa.name }} ({{ pa.species }} · {{ pa.breed || 'Native' }})
                        </div>
                      </div>
                    </div>
                    <div class="pend-actions">
                      <button type="button" class="cl-btn cl-btn-outline cl-btn-xs" @click="openPetDocModal(pa)">
                        View
                      </button>
                      <button type="button" class="cl-btn cl-btn-primary cl-btn-xs" :disabled="saving" @click="approvePendingAnimal(pa)">
                        ✓ Approve
                      </button>
                      <button type="button" class="cl-btn cl-btn-danger-outline cl-btn-xs" :disabled="saving" @click="rejectPendingAnimal(pa)">
                        ✕ Reject
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Pending Livestock Category -->
            <div v-if="pendingLivestock.length" class="cd-pend-cat-wrap">
              <button type="button" class="cd-pend-cat-head" @click="pendingCatOpen.livestock = !pendingCatOpen.livestock">
                <div class="cd-cat-left">
                  <div class="cd-cat-icon is-livestock" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                      <path d="M4 11.2 12 5l8 6.2V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z" />
                      <path d="M9.5 20v-5.5h5V20" />
                    </svg>
                  </div>
                  <div>
                    <strong>Livestock</strong>
                    <span>{{ pendingLivestock.length }} pending {{ pendingLivestock.length === 1 ? 'document' : 'documents' }}</span>
                  </div>
                </div>
                <span class="cd-rep-chev" :class="{ 'is-rotated': pendingCatOpen.livestock }">⌄</span>
              </button>

              <div v-if="pendingCatOpen.livestock" class="cd-pend-cards">
                <div v-for="pa in pendingLivestock" :key="pa.id" class="cd-pend-animal-box">
                  <div class="cd-pend-animal-top">
                    <div class="cd-pend-animal-left">
                      <div class="cd-animal-thumb is-livestock">
                        <img v-if="pa.photo_url" :src="pa.photo_url" :alt="pa.name" />
                        <span v-else>{{ initialLetter(pa.name) }}</span>
                      </div>
                      <div>
                        <div class="cd-animal-title">
                          <strong>{{ pa.name }}</strong>
                          <span class="cd-pend-amber">1 pending</span>
                        </div>
                        <div class="cd-animal-meta">{{ pa.species }} · {{ pa.breed || 'Native' }} · Livestock</div>
                      </div>
                    </div>
                    <span class="cd-uptodate-pill">Up to date</span>
                  </div>

                  <div class="cd-doc-row">
                    <div class="cd-doc-left">
                      <div class="cd-doc-ico" aria-hidden="true">📘</div>
                      <div>
                        <div class="cd-animal-title">
                          <strong>Livestock health booklet</strong>
                          <span class="cd-pend-amber">Pending approval</span>
                        </div>
                        <div class="cd-animal-meta">
                          Health record · Livestock information · Belongs to {{ pa.name }} ({{ pa.species }})
                        </div>
                      </div>
                    </div>
                    <div class="pend-actions">
                      <button type="button" class="cl-btn cl-btn-outline cl-btn-xs" @click="openPetDocModal(pa)">
                        View
                      </button>
                      <button type="button" class="cl-btn cl-btn-primary cl-btn-xs" :disabled="saving" @click="approvePendingAnimal(pa)">
                        ✓ Approve
                      </button>
                      <button type="button" class="cl-btn cl-btn-danger-outline cl-btn-xs" :disabled="saving" @click="rejectPendingAnimal(pa)">
                        ✕ Reject
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </template>
          <p class="cd-pend-note">Uploaded documents are marked Pending until the super admin approves them.</p>
        </section>
      </template>

      <template v-else>
        <!-- Animals of Client Header Bar -->
        <section class="cd-animals-bar">
          <div>
            <h2>Animals of {{ selectedClient.name }}</h2>
            <p>Select a category to see its animals</p>
          </div>

          <div class="cd-animals-actions">
            <button type="button" class="cl-btn cl-btn-danger cl-btn-sm" @click="detailSection = 'reports'">
              📄 Reports
            </button>
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="openPendingSection">
              ▤ Pending documents
              <span class="cd-badge-count">{{ pendingAnimals.length }}</span>
            </button>
            <button type="button" class="cl-btn cl-btn-primary cl-btn-sm" @click="openAddAnimalModal('pet')">
              + Add animal
            </button>
          </div>
        </section>

        <!-- Category Bars: Pet & Livestock -->
        <section class="cd-categories">
          <!-- Pet Category -->
          <div class="cd-cat-card" :class="{ 'is-open': expandedCategory === 'pet' }">
            <button type="button" class="cd-cat-trigger" @click="toggleCategory('pet')">
              <div class="cd-cat-left">
                <div class="cd-cat-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24">
                    <ellipse cx="6.2" cy="11.2" rx="1.7" ry="2.2" />
                    <ellipse cx="9.8" cy="6.8" rx="1.7" ry="2.2" />
                    <ellipse cx="14.2" cy="6.8" rx="1.7" ry="2.2" />
                    <ellipse cx="17.8" cy="11.2" rx="1.7" ry="2.2" />
                    <path d="M12 11.5c-2.6 0-4.8 2.7-4.8 4.9 0 1.5 1.1 2.3 2.4 2.3.9 0 1.5-.4 2.4-.4s1.5.4 2.4.4c1.3 0 2.4-.8 2.4-2.3 0-2.2-2.2-4.9-4.8-4.9z" />
                  </svg>
                </div>
                <div>
                  <strong>Pet</strong>
                  <span>{{ approvedPets.length }} {{ approvedPets.length === 1 ? 'animal' : 'animals' }}</span>
                </div>
              </div>
              <span class="cd-chevron" :class="{ 'is-rotated': expandedCategory === 'pet' }">›</span>
            </button>

            <div v-if="expandedCategory === 'pet'" class="cd-cat-body">
              <div v-if="!approvedPets.length" class="cd-cat-empty">
                No registered pets yet.
              </div>
              <div v-else class="cd-animal-grid">
                <div v-for="a in approvedPets" :key="a.id" class="cd-animal-item">
                  <div class="cd-animal-main" @click="openAnimalDetail(a)">
                    <div class="cd-animal-thumb">
                      <img v-if="a.photo_url" :src="a.photo_url" :alt="a.name" />
                      <span v-else>{{ initialLetter(a.name) }}</span>
                    </div>
                    <div class="cd-animal-info">
                      <div class="cd-animal-title">
                        <strong>{{ a.name }}</strong>
                        <span class="cd-code-tag">{{ a.animal_code }}</span>
                        <span v-if="a.is_castrated" class="cd-neutered-tag">Spayed/Neutered</span>
                      </div>
                      <div class="cd-animal-meta">
                        {{ a.species }}{{ a.breed ? ` · ${a.breed}` : '' }} · {{ formatSex(a.sex) }} · {{ a.age_label || '—' }}
                        <template v-if="a.color"> · {{ a.color }}</template>
                      </div>
                    </div>
                  </div>
                  <button type="button" class="cl-btn cl-btn-outline cl-btn-xs" @click="openAnimalDetail(a)">
                    Records ({{ (a.service_records || []).length }})
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Livestock Category -->
          <div class="cd-cat-card" :class="{ 'is-open': expandedCategory === 'livestock' }">
            <button type="button" class="cd-cat-trigger" @click="toggleCategory('livestock')">
              <div class="cd-cat-left">
                <div class="cd-cat-icon is-livestock" aria-hidden="true">
                  <svg viewBox="0 0 24 24">
                    <path d="M4 11.2 12 5l8 6.2V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z" />
                    <path d="M9.5 20v-5.5h5V20" />
                  </svg>
                </div>
                <div>
                  <strong>Livestock</strong>
                  <span>{{ approvedLivestock.length }} {{ approvedLivestock.length === 1 ? 'animal' : 'animals' }}</span>
                </div>
              </div>
              <span class="cd-chevron" :class="{ 'is-rotated': expandedCategory === 'livestock' }">›</span>
            </button>

            <div v-if="expandedCategory === 'livestock'" class="cd-cat-body">
              <div v-if="!approvedLivestock.length" class="cd-cat-empty">
                No registered livestock yet.
              </div>
              <div v-else class="cd-animal-grid">
                <div v-for="a in approvedLivestock" :key="a.id" class="cd-animal-item">
                  <div class="cd-animal-main" @click="openAnimalDetail(a)">
                    <div class="cd-animal-thumb is-livestock">
                      <img v-if="a.photo_url" :src="a.photo_url" :alt="a.name" />
                      <span v-else>{{ initialLetter(a.name) }}</span>
                    </div>
                    <div class="cd-animal-info">
                      <div class="cd-animal-title">
                        <strong>{{ a.name }}</strong>
                        <span class="cd-code-tag">{{ a.animal_code }}</span>
                        <span class="cd-head-tag">{{ a.head_count || 1 }} head{{ (a.head_count || 1) === 1 ? '' : 's' }}</span>
                      </div>
                      <div class="cd-animal-meta">
                        {{ a.species }}{{ a.breed ? ` · ${a.breed}` : '' }} · {{ formatSex(a.sex) }} · {{ a.age_label || '—' }}
                        <template v-if="a.color"> · {{ a.color }}</template>
                      </div>
                    </div>
                  </div>
                  <button type="button" class="cl-btn cl-btn-outline cl-btn-xs" @click="openAnimalDetail(a)">
                    Records ({{ (a.service_records || []).length }})
                  </button>
                </div>
              </div>
            </div>
          </div>
        </section>
      </template>
    </template>

    <!-- ── CLIENT RECORDS LIST VIEW (Image 1) ────────────────────────────── -->
    <template v-else>
      <header class="cl-head">
        <div>
          <div class="cl-accent-bar" />
          <h1>Client records</h1>
          <p>Registered clients</p>
        </div>
        <div class="cl-actions">
          <button type="button" class="cl-btn cl-btn-primary" @click="openCreateClient">
            + Add record
          </button>
        </div>
      </header>

      <section class="cl-search-block">
        <div class="cl-search-title">Search clients</div>
        <input
          v-model="search"
          type="text"
          class="cl-search-input"
          placeholder="Search clients"
          @input="debouncedLoad"
        />
      </section>

      <section class="cl-table-card">
        <div class="cl-table-scroll">
          <table class="cl-table">
            <thead>
              <tr>
                <th>CLIENT ID</th>
                <th>FULL NAME</th>
                <th>GENDER</th>
                <th>CONTACT NO.</th>
                <th>ADDRESS</th>
                <th>LIVESTOCK</th>
                <th>PETS</th>
                <th>STATUS</th>
                <th>DATE REGISTERED</th>
                <th aria-label="Open" />
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading && !clients.length">
                <td colspan="10" class="cl-empty-cell">Loading clients...</td>
              </tr>
              <tr v-else-if="!clients.length">
                <td colspan="10" class="cl-empty-cell">No clients match your search.</td>
              </tr>
              <tr
                v-for="c in clients"
                :key="c.id"
                class="cl-row"
                @click="openClient(c.id)"
              >
                <td class="col-mono">{{ c.client_code }}</td>
                <td class="col-name">{{ c.name }}</td>
                <td>{{ c.sex || '—' }}</td>
                <td>{{ c.contact || '—' }}</td>
                <td class="col-addr">{{ c.address || c.barangay || '—' }}</td>
                <td class="col-count">{{ c.livestock_count ?? c.livestock_heads ?? 0 }}</td>
                <td class="col-count">{{ c.pets_count ?? 0 }}</td>
                <td>
                  <span class="cl-status-pill" :class="clientStatusClass(c.status)">
                    {{ c.status || 'Active' }}
                  </span>
                </td>
                <td class="col-mono">{{ formatDashDate(c.registered_at || c.created_at) }}</td>
                <td class="col-arrow">›</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <footer class="cl-footer">
        <div class="cl-footer-info">
          Showing <strong>{{ meta.from }}–{{ meta.to }}</strong> of <strong>{{ meta.total }}</strong> clients · {{ meta.per_page }} per page
        </div>
        <div class="cl-pager">
          <button
            type="button"
            class="cl-page-btn"
            :disabled="meta.current_page <= 1 || loading"
            @click="goToPage(meta.current_page - 1)"
          >
            ‹ Previous
          </button>
          <button
            v-for="p in pageNumbers"
            :key="p"
            type="button"
            class="cl-page-num"
            :class="{ active: p === meta.current_page }"
            :disabled="loading"
            @click="goToPage(p)"
          >
            {{ p }}
          </button>
          <button
            type="button"
            class="cl-page-btn"
            :disabled="meta.current_page >= meta.last_page || loading"
            @click="goToPage(meta.current_page + 1)"
          >
            Next ›
          </button>
        </div>
      </footer>
    </template>

    <!-- ── ADD CLIENT RECORD MODAL ───────────────────────────────────────── -->
    <q-dialog v-model="addClientDialog" persistent>
      <div class="cl-modal">
        <div class="cl-modal-head">
          <div>
            <h3>Add client record</h3>
            <p>Register a new pet owner or livestock keeper in Tagum City.</p>
          </div>
          <button type="button" class="cl-modal-close" @click="addClientDialog = false">✕</button>
        </div>

        <form @submit.prevent="createClient">
          <div class="cl-form-grid">
            <label class="cl-field cl-span-2">
              <span>FULL NAME *</span>
              <input v-model.trim="addClientForm.name" type="text" required placeholder="e.g., Juan Dela Cruz" />
            </label>

            <label class="cl-field">
              <span>CONTACT NO. *</span>
              <input v-model.trim="addClientForm.contact" type="text" required placeholder="0917 000 0000" />
            </label>

            <label class="cl-field">
              <span>GENDER *</span>
              <select v-model="addClientForm.sex" required>
                <option value="M">M (Male)</option>
                <option value="F">F (Female)</option>
              </select>
            </label>

            <label class="cl-field">
              <span>BARANGAY *</span>
              <select v-model="addClientForm.barangay" required>
                <option v-for="b in BARANGAY_NAMES" :key="b" :value="b">{{ b }}</option>
              </select>
            </label>

            <label class="cl-field">
              <span>BIRTHDAY</span>
              <input v-model="addClientForm.birthday" type="date" />
            </label>

            <label class="cl-field cl-span-2">
              <span>ADDRESS *</span>
              <input v-model.trim="addClientForm.address" type="text" required placeholder="Barangay, Tagum City, Davao del Norte" />
            </label>
          </div>

          <div class="cl-modal-footer">
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="addClientDialog = false">
              Cancel
            </button>
            <button type="submit" class="cl-btn cl-btn-primary cl-btn-sm" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save record' }}
            </button>
          </div>
        </form>
      </div>
    </q-dialog>

    <!-- ── EDIT CLIENT INFORMATION MODAL (Image 3) ───────────────────────── -->
    <q-dialog v-model="editClientDialog" persistent>
      <div class="cl-modal">
        <div class="cl-modal-head">
          <div>
            <h3>Edit client information</h3>
            <p>Only client details can be changed here. Animal records stay as they are.</p>
          </div>
          <button type="button" class="cl-modal-close" @click="editClientDialog = false">✕</button>
        </div>

        <form @submit.prevent="saveEditClient">
          <div class="cl-form-grid">
            <label class="cl-field cl-span-2">
              <span>CLIENT ID</span>
              <input :value="editClientForm.client_code" type="text" class="is-readonly" readonly />
            </label>

            <label class="cl-field cl-span-2">
              <span>FULL NAME</span>
              <input v-model.trim="editClientForm.name" type="text" required />
            </label>

            <label class="cl-field">
              <span>CONTACT NO.</span>
              <input v-model.trim="editClientForm.contact" type="text" required />
            </label>

            <label class="cl-field">
              <span>DATE REGISTERED</span>
              <input :value="formatDashDate(editClientForm.registered_at)" type="text" class="is-readonly" readonly />
            </label>

            <label class="cl-field cl-span-2">
              <span>ADDRESS</span>
              <input v-model.trim="editClientForm.address" type="text" required />
            </label>

            <label class="cl-field cl-span-2">
              <span>STATUS</span>
              <select v-model="editClientForm.status">
                <option value="Active">Active</option>
                <option value="Non-active">Non-active</option>
              </select>
            </label>
          </div>

          <div class="cl-modal-footer">
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="editClientDialog = false">
              Cancel
            </button>
            <button type="submit" class="cl-btn cl-btn-primary cl-btn-sm" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save changes' }}
            </button>
          </div>
        </form>
      </div>
    </q-dialog>

    <!-- ── ADD ANIMAL MODAL (Image 4) ────────────────────────────────────── -->
    <q-dialog v-model="animalDialog" persistent>
      <div class="cl-modal">
        <div class="cl-modal-head">
          <div>
            <h3>Add animal</h3>
            <p>Add a new animal for {{ selectedClient?.name }}. Fields marked * are required.</p>
          </div>
          <button type="button" class="cl-modal-close" @click="animalDialog = false">✕</button>
        </div>

        <form @submit.prevent="saveAnimal">
          <!-- Photo Upload Block -->
          <div class="am-photo-row">
            <div class="am-photo-preview">
              <img v-if="animalPhotoPreview" :src="animalPhotoPreview" alt="Pet preview" />
              <svg v-else viewBox="0 0 24 24" aria-hidden="true">
                <ellipse cx="6.2" cy="11.2" rx="1.7" ry="2.2" />
                <ellipse cx="9.8" cy="6.8" rx="1.7" ry="2.2" />
                <ellipse cx="14.2" cy="6.8" rx="1.7" ry="2.2" />
                <ellipse cx="17.8" cy="11.2" rx="1.7" ry="2.2" />
                <path d="M12 11.5c-2.6 0-4.8 2.7-4.8 4.9 0 1.5 1.1 2.3 2.4 2.3.9 0 1.5-.4 2.4-.4s1.5.4 2.4.4c1.3 0 2.4-.8 2.4-2.3 0-2.2-2.2-4.9-4.8-4.9z" />
              </svg>
            </div>
            <div class="am-photo-meta">
              <strong>{{ animalForm.category === 'pet' ? 'Pet photo' : 'Livestock photo' }}</strong>
              <span>Optional. JPG or PNG.</span>
              <input
                ref="animalPhotoInput"
                type="file"
                accept="image/jpeg,image/png"
                style="display: none"
                @change="onAnimalPhotoPicked"
              />
              <button type="button" class="am-upload-btn" @click="animalPhotoInput?.click()">
                Upload photo
              </button>
            </div>
          </div>

          <!-- Category Toggle -->
          <div class="cl-field" style="margin-bottom: 12px;">
            <span>CATEGORY *</span>
            <div class="am-cat-toggle">
              <button
                type="button"
                class="am-cat-btn"
                :class="{ active: animalForm.category === 'pet' }"
                @click="switchAnimalCategory('pet')"
              >
                Pet
              </button>
              <button
                type="button"
                class="am-cat-btn"
                :class="{ active: animalForm.category === 'livestock' }"
                @click="switchAnimalCategory('livestock')"
              >
                Livestock
              </button>
            </div>
          </div>

          <div class="cl-form-grid">
            <label class="cl-field">
              <span>{{ animalForm.category === 'pet' ? 'PET NAME *' : 'ANIMAL / HERD NAME *' }}</span>
              <input v-model.trim="animalForm.name" type="text" required :placeholder="animalForm.category === 'pet' ? 'Pet name' : 'Herd / tag name'" />
            </label>

            <label class="cl-field">
              <span>SPECIES *</span>
              <select v-model="animalForm.species" required>
                <option value="" disabled>Select</option>
                <option v-for="sp in activeSpeciesOptions" :key="sp" :value="sp">{{ sp }}</option>
              </select>
            </label>

            <label class="cl-field">
              <span>BREED *</span>
              <input v-model.trim="animalForm.breed" type="text" required placeholder="Breed" />
            </label>

            <label class="cl-field">
              <span>SEX *</span>
              <select v-model="animalForm.sex" required>
                <option value="" disabled>Select</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
              </select>
            </label>

            <label class="cl-field">
              <span>COLOR</span>
              <input v-model.trim="animalForm.color" type="text" placeholder="Color" />
            </label>

            <label class="cl-field">
              <span>BIRTHDAY *</span>
              <input v-model="animalForm.birthday" type="date" required />
            </label>

            <label v-if="animalForm.category === 'livestock'" class="cl-field cl-span-2">
              <span>HEAD COUNT</span>
              <input v-model.number="animalForm.head_count" type="number" min="1" max="5000" />
            </label>

            <label class="cl-field">
              <span>OWNER</span>
              <input :value="selectedClient?.name || ''" type="text" class="is-readonly" readonly />
            </label>

            <label class="cl-field">
              <span>{{ animalForm.category === 'pet' ? 'UNIQUE PET ID' : 'UNIQUE TAG ID' }}</span>
              <input :value="previewAnimalCode" type="text" class="is-readonly" readonly />
            </label>
          </div>

          <div class="cl-modal-footer">
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="animalDialog = false">
              Cancel
            </button>
            <button type="submit" class="cl-btn cl-btn-primary cl-btn-sm" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save animal' }}
            </button>
          </div>
        </form>
      </div>
    </q-dialog>

    <!-- ── PET INFORMATION DOCUMENT MODAL (Image 3) ──────────────────────── -->
    <q-dialog v-model="petDocModalOpen">
      <div v-if="docAnimal" class="cl-modal cl-modal-doc" style="width: 780px; max-width: 94vw;">
        <div class="cl-modal-head">
          <div class="cd-pend-animal-left">
            <div class="cd-animal-thumb">
              <img v-if="docAnimal.photo_url" :src="docAnimal.photo_url" :alt="docAnimal.name" />
              <span v-else>{{ initialLetter(docAnimal.name) }}</span>
            </div>
            <div>
              <div class="cd-animal-title">
                <h3>{{ docAnimal.category === 'livestock' ? 'Livestock' : 'Pet' }} Information — {{ docAnimal.name }}</h3>
                <span class="cd-uptodate-pill">Up to date</span>
              </div>
              <p>Review pet profile, owner details, and immunization records</p>
            </div>
          </div>
          <button type="button" class="cl-modal-close" @click="petDocModalOpen = false">✕</button>
        </div>

        <div class="doc-grid">
          <div class="doc-field">
            <div class="doc-lbl">PET NAME <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docAnimal.name }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">UNIQUE PET ID <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docAnimal.animal_code || '—' }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">SPECIES <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docAnimal.species || '—' }}</div>
          </div>

          <div class="doc-field">
            <div class="doc-lbl">BREED <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docAnimal.breed || 'Native' }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">DATE OF BIRTH <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ formatDobDetailed(docAnimal.birthday) }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">AGE <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docAnimal.age_label || '—' }}</div>
          </div>

          <div class="doc-field">
            <div class="doc-lbl">OWNER <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ selectedClient?.name || '—' }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">ATTENDING VETERINARIAN <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docSummary.vet }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">ANTI-RABIES ({{ docSummary.rabiesBatch }}) <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docSummary.rabiesRange }}</div>
          </div>

          <div class="doc-field">
            <div class="doc-lbl">5-IN-1 DHPP ({{ docSummary.dhppBatch }}) <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docSummary.dhppRange }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">DEWORMING ({{ docSummary.dewormBatch }}) <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docSummary.dewormRange }}</div>
          </div>
          <div class="doc-field">
            <div class="doc-lbl">NEXT DUE TREATMENT <span class="doc-ro">NOT EDITABLE</span></div>
            <div class="doc-box">{{ docSummary.nextDue }}</div>
          </div>
        </div>

        <div class="cl-modal-footer doc-footer">
          <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="petCardModalOpen = true">
            Show picture
          </button>
          <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="petDocModalOpen = false">
            Close
          </button>
          <button type="button" class="cl-btn cl-btn-danger cl-btn-sm" :disabled="saving" @click="rejectPendingAnimal(docAnimal, true)">
            Reject
          </button>
          <button type="button" class="cl-btn cl-btn-primary cl-btn-sm" :disabled="saving" @click="approvePendingAnimal(docAnimal, true)">
            Approve
          </button>
        </div>
      </div>
    </q-dialog>

    <!-- ── PET VACCINATION & HEALTH CARD MODAL (Image 4) ─────────────────── -->
    <q-dialog v-model="petCardModalOpen">
      <div v-if="docAnimal" class="cl-modal cl-modal-card" style="width: 700px; max-width: 94vw;">
        <div class="pcard-banner">
          <div class="pcard-left">
            <div class="pcard-avatar">
              <img v-if="docAnimal.photo_url" :src="docAnimal.photo_url" :alt="docAnimal.name" />
              <span v-else>{{ initialLetter(docAnimal.name) }}</span>
            </div>
            <div>
              <div class="pcard-kicker">PET VACCINATION &amp; HEALTH CARD</div>
              <h3>{{ docAnimal.name }}</h3>
              <p>{{ docAnimal.species }} · {{ docAnimal.breed || 'Native' }} · {{ formatSex(docAnimal.sex) }} · {{ docAnimal.color || 'Native' }}</p>
            </div>
          </div>
          <div class="pcard-qr-box">
            <svg viewBox="0 0 21 21" class="pcard-qr-svg" aria-hidden="true">
              <rect width="21" height="21" fill="#fff" />
              <rect x="1" y="1" width="6" height="6" fill="#0f5a2c" />
              <rect x="2" y="2" width="4" height="4" fill="#fff" />
              <rect x="3" y="3" width="2" height="2" fill="#0f5a2c" />
              <rect x="14" y="1" width="6" height="6" fill="#0f5a2c" />
              <rect x="15" y="2" width="4" height="4" fill="#fff" />
              <rect x="16" y="3" width="2" height="2" fill="#0f5a2c" />
              <rect x="1" y="14" width="6" height="6" fill="#0f5a2c" />
              <rect x="2" y="15" width="4" height="4" fill="#fff" />
              <rect x="3" y="16" width="2" height="2" fill="#0f5a2c" />
              <rect x="9" y="2" width="2" height="2" fill="#0f5a2c" />
              <rect x="10" y="6" width="2" height="2" fill="#0f5a2c" />
              <rect x="8" y="9" width="3" height="2" fill="#0f5a2c" />
              <rect x="13" y="9" width="2" height="3" fill="#0f5a2c" />
              <rect x="17" y="10" width="2" height="2" fill="#0f5a2c" />
              <rect x="9" y="13" width="2" height="2" fill="#0f5a2c" />
              <rect x="13" y="14" width="3" height="2" fill="#0f5a2c" />
              <rect x="17" y="15" width="2" height="4" fill="#0f5a2c" />
              <rect x="10" y="17" width="3" height="2" fill="#0f5a2c" />
            </svg>
            <span>{{ docAnimal.animal_code || 'TCV-2026-0001' }}</span>
          </div>
        </div>

        <div class="pcard-body">
          <div class="pcard-sec-head">
            <span>VACCINATION RECORDS</span>
            <small>{{ docVaccinationRows.length }} {{ docVaccinationRows.length === 1 ? 'record' : 'records' }}</small>
          </div>
          <table class="pcard-table">
            <thead>
              <tr>
                <th>DATE</th>
                <th>VACCINE</th>
                <th>BATCH</th>
                <th>NEXT</th>
                <th>VET</th>
                <th>STATUS</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!docVaccinationRows.length">
                <td colspan="6" class="pcard-empty-td">
                  <div class="pcard-empty-box">No vaccination records on file yet.</div>
                </td>
              </tr>
              <tr v-for="r in docVaccinationRows" :key="r.id">
                <td>{{ formatShortDate(r.service_date) }}</td>
                <td>{{ r.treatment_type }}</td>
                <td>{{ r.batch_lot_no || '—' }}</td>
                <td>{{ r.next_due_date ? formatShortDate(r.next_due_date) : '—' }}</td>
                <td>{{ r.handled_by || '—' }}</td>
                <td><span class="cd-uptodate-pill">Up to date</span></td>
              </tr>
            </tbody>
          </table>

          <div class="pcard-sec-head" style="margin-top: 16px;">
            <span>DEWORMING RECORDS</span>
            <small>{{ docDewormingRows.length }} {{ docDewormingRows.length === 1 ? 'record' : 'records' }}</small>
          </div>
          <table class="pcard-table">
            <thead>
              <tr>
                <th>DATE</th>
                <th>VACCINE</th>
                <th>BATCH</th>
                <th>NEXT</th>
                <th>VET</th>
                <th>STATUS</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!docDewormingRows.length">
                <td colspan="6" class="pcard-empty-td">
                  <div class="pcard-empty-box">No deworming records on file yet.</div>
                </td>
              </tr>
              <tr v-for="r in docDewormingRows" :key="r.id">
                <td>{{ formatShortDate(r.service_date) }}</td>
                <td>{{ r.treatment_type }}</td>
                <td>{{ r.batch_lot_no || '—' }}</td>
                <td>{{ r.next_due_date ? formatShortDate(r.next_due_date) : '—' }}</td>
                <td>{{ r.handled_by || '—' }}</td>
                <td><span class="cd-uptodate-pill">Up to date</span></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="pcard-footer">
          <div class="pcard-owner">
            <span>Owner: <strong>{{ selectedClient?.name }}</strong></span>
            <span class="pcard-dot">·</span>
            <span>Unique Pet ID: <strong>{{ docAnimal.animal_code || '—' }}</strong></span>
          </div>
          <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="petCardModalOpen = false">
            Close
          </button>
        </div>
      </div>
    </q-dialog>

    <!-- ── INDIVIDUAL ANIMAL SERVICE RECORDS MODAL ───────────────────────── -->
    <q-dialog v-model="animalDetailOpen">
      <div v-if="activeAnimal" class="cl-modal cl-modal-wide">
        <div class="cl-modal-head">
          <div>
            <h3>{{ activeAnimal.name }}</h3>
            <p>{{ activeAnimal.species }}{{ activeAnimal.breed ? ` · ${activeAnimal.breed}` : '' }} · {{ activeAnimal.animal_code }}</p>
          </div>
          <div class="cl-actions">
            <button type="button" class="cl-btn cl-btn-primary cl-btn-xs" @click="openClinicalModalForAnimal(activeAnimal.id)">
              + Add clinical record
            </button>
            <button type="button" class="cl-modal-close" @click="animalDetailOpen = false">✕</button>
          </div>
        </div>

        <div class="cd-summary-card" style="margin-bottom: 14px; padding: 14px 16px;">
          <div class="cd-summary-cell">
            <span class="cd-label">SEX · AGE</span>
            <strong class="cd-val">{{ formatSex(activeAnimal.sex) }} · {{ activeAnimal.age_label || '—' }}</strong>
          </div>
          <div class="cd-summary-cell">
            <span class="cd-label">COLOR</span>
            <strong class="cd-val">{{ activeAnimal.color || '—' }}</strong>
          </div>
        </div>

        <div class="rep-sec-title">Service Records ({{ (activeAnimal.service_records || []).length }})</div>
        <div v-if="!(activeAnimal.service_records || []).length" class="cd-cat-empty">
          No service records yet for {{ activeAnimal.name }}.
        </div>
        <div v-else class="rep-table-wrap">
          <table class="rep-table">
            <thead>
              <tr>
                <th>DATE</th>
                <th>TREATMENT</th>
                <th>MEDICINE / LOT</th>
                <th>HANDLED BY</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="rec in activeAnimal.service_records" :key="rec.id">
                <td>{{ formatDashDate(rec.service_date) }}</td>
                <td>{{ rec.treatment_type }}</td>
                <td>{{ rec.vaccine_or_drug || rec.batch_lot_no || '—' }}</td>
                <td>{{ rec.handled_by || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </q-dialog>

    <!-- ── ADD CLINICAL RECORD MODAL ─────────────────────────────────────── -->
    <q-dialog v-model="clinicalDialog" persistent>
      <div class="cl-modal">
        <div class="cl-modal-head">
          <div>
            <h3>Add clinical record</h3>
            <p>Log a veterinary service for {{ selectedClient?.name }}.</p>
          </div>
          <button type="button" class="cl-modal-close" @click="clinicalDialog = false">✕</button>
        </div>

        <form @submit.prevent="saveClinical">
          <div class="cl-form-grid">
            <label class="cl-field cl-span-2">
              <span>ANIMAL *</span>
              <select v-model="clinicalForm.animal_id" required>
                <option :value="null" disabled>Select animal...</option>
                <option v-for="a in approvedAllAnimals" :key="a.id" :value="a.id">
                  {{ a.name }} ({{ a.species }} · {{ a.animal_code }})
                </option>
              </select>
            </label>

            <label class="cl-field">
              <span>PROGRAM *</span>
              <select v-model="clinicalForm.program" required>
                <option value="v">Vaccination</option>
                <option value="l">Livestock / Deworming</option>
                <option value="c">Castration</option>
              </select>
            </label>

            <label class="cl-field">
              <span>DATE *</span>
              <input v-model="clinicalForm.service_date" type="date" required />
            </label>

            <label class="cl-field">
              <span>TREATMENT TYPE *</span>
              <input v-model.trim="clinicalForm.treatment_type" type="text" required placeholder="e.g., Anti-Rabies Vaccine" />
            </label>

            <label class="cl-field">
              <span>BATCH / LOT NO.</span>
              <input v-model.trim="clinicalForm.batch_lot_no" type="text" placeholder="e.g., VX-2026-014" />
            </label>

            <label class="cl-field cl-span-2">
              <span>HANDLED BY *</span>
              <input v-model.trim="clinicalForm.handled_by" type="text" required placeholder="e.g., Dr. Maria Santos" />
            </label>
          </div>

          <div class="cl-modal-footer">
            <button type="button" class="cl-btn cl-btn-outline cl-btn-sm" @click="clinicalDialog = false">Cancel</button>
            <button type="submit" class="cl-btn cl-btn-primary cl-btn-sm" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save clinical record' }}
            </button>
          </div>
        </form>
      </div>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import { clientsApi } from '@/services/vrmsService'
import { BARANGAY_NAMES } from '@/assets/tagumBarangays'

const $q = useQuasar()

const loading = ref(false)
const saving = ref(false)
const search = ref('')
const clients = ref([])
const page = ref(1)
const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
  from: 0,
  to: 0,
})

const selectedClient = ref(null)
const detailSection = ref('animals')
const expandedCategory = ref(null)
const expandedReportId = ref(null)
const pendingCatOpen = reactive({ pet: true, livestock: true })

// Add Client modal
const addClientDialog = ref(false)
const addClientForm = reactive({
  name: '',
  contact: '',
  sex: 'M',
  barangay: 'Apokon',
  birthday: '',
  address: '',
})

// Edit Client modal
const editClientDialog = ref(false)
const editClientForm = reactive({
  id: null,
  client_code: '',
  name: '',
  contact: '',
  registered_at: '',
  address: '',
  status: 'Active',
})

// Add Animal modal
const animalDialog = ref(false)
const animalPhotoInput = ref(null)
const animalPhotoFile = ref(null)
const animalPhotoPreview = ref('')
const animalForm = reactive({
  category: 'pet',
  name: '',
  species: '',
  breed: '',
  sex: '',
  color: '',
  birthday: '',
  head_count: 1,
})

// Pending Document Inspection & Health Card Modals
const petDocModalOpen = ref(false)
const petCardModalOpen = ref(false)
const docAnimal = ref(null)
const animalDetailOpen = ref(false)
const activeAnimal = ref(null)
const clinicalDialog = ref(false)
const clinicalForm = reactive({
  animal_id: null,
  program: 'v',
  service_date: new Date().toISOString().slice(0, 10),
  treatment_type: '',
  batch_lot_no: '',
  handled_by: '',
})

let searchTimer = null

const petSpeciesOptions = ['Dog', 'Cat', 'Rabbit', 'Bird', 'Other']
const livestockSpeciesOptions = ['Swine', 'Cattle', 'Goat', 'Carabao', 'Chicken', 'Duck', 'Horse', 'Other']

const activeSpeciesOptions = computed(() => (
  animalForm.category === 'pet' ? petSpeciesOptions : livestockSpeciesOptions
))

const previewAnimalCode = computed(() => {
  if (animalForm.category === 'pet') {
    return selectedClient.value?.next_pet_code || 'TCV-2026-0001'
  }
  return selectedClient.value?.next_livestock_code || 'LV-101'
})

const pageNumbers = computed(() => {
  const totalPages = Math.max(1, meta.last_page || 1)
  return Array.from({ length: totalPages }, (_, i) => i + 1)
})

const approvedPets = computed(() => (
  (selectedClient.value?.animals || []).filter((a) => a.category !== 'livestock' && a.approval_status === 'approved')
))

const approvedLivestock = computed(() => (
  (selectedClient.value?.animals || []).filter((a) => a.category === 'livestock' && a.approval_status === 'approved')
))

const approvedAllAnimals = computed(() => (
  (selectedClient.value?.animals || []).filter((a) => a.approval_status === 'approved')
))

const pendingAnimals = computed(() => (
  (selectedClient.value?.animals || []).filter((a) => a.approval_status === 'pending')
))

const pendingPets = computed(() => (
  pendingAnimals.value.filter((a) => a.category !== 'livestock')
))

const pendingLivestock = computed(() => (
  pendingAnimals.value.filter((a) => a.category === 'livestock')
))

const clientReportItems = computed(() => selectedClient.value?.incidents || [])

const docVaccinationRows = computed(() => (
  (docAnimal.value?.service_records || []).filter((r) => r.program === 'v')
))

const docDewormingRows = computed(() => (
  (docAnimal.value?.service_records || []).filter((r) => r.program === 'l')
))

const docSummary = computed(() => {
  const recs = docAnimal.value?.service_records || []
  const rabies = recs.find((r) => r.program === 'v' && /rabies/i.test(r.treatment_type || '')) || recs.find((r) => r.program === 'v')
  const dhpp = recs.find((r) => r.program === 'v' && /dhpp|5-in-1/i.test(r.treatment_type || ''))
  const deworm = recs.find((r) => r.program === 'l')
  const vet = recs.find((r) => r.handled_by)?.handled_by || 'Dr. Maria Santos'

  const fmtRange = (r) => {
    if (!r) return 'No record yet'
    const start = formatShortDate(r.service_date)
    const end = r.next_due_date ? formatShortDate(r.next_due_date) : 'Completed'
    return `${start} → ${end}`
  }

  const nextRec = [deworm, rabies, dhpp].filter((r) => r?.next_due_date).sort((a, b) => String(a.next_due_date).localeCompare(String(b.next_due_date)))[0]

  return {
    vet,
    rabiesBatch: rabies?.batch_lot_no || 'RB-2601',
    rabiesRange: fmtRange(rabies),
    dhppBatch: dhpp?.batch_lot_no || 'DH-2601',
    dhppRange: fmtRange(dhpp),
    dewormBatch: deworm?.batch_lot_no || 'DW-2609',
    dewormRange: fmtRange(deworm),
    nextDue: nextRec ? `${nextRec.treatment_type} (Due ${formatShortDate(nextRec.next_due_date)})` : 'None scheduled',
  }
})

function reportDisplayTitle(rep) {
  const map = {
    0: 'Stray animals',
    1: 'Sick / dead animal',
    2: 'Animal bite',
    3: 'Suspected outbreak',
  }
  return rep.type_label || map[rep.type] || rep.other_type || 'Incident report'
}

function reportDisplayStatus(rep) {
  const label = rep.status_label || 'Received'
  if (label === 'Received') return 'New'
  return label
}

function reportPillClass(rep) {
  const s = reportDisplayStatus(rep)
  if (s === 'Resolved') return 'is-resolved'
  if (s === 'In progress') return 'is-progress'
  return 'is-new'
}

function formatShortDate(val) {
  if (!val) return '—'
  const iso = String(val).slice(0, 10)
  const d = new Date(`${iso}T00:00:00`)
  if (Number.isNaN(d.getTime())) return iso
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function formatDobDetailed(val) {
  if (!val) return '—'
  const iso = String(val).slice(0, 10)
  const parts = iso.split('-')
  if (parts.length !== 3) return iso
  return `${parts[1]}/${parts[2]}/${parts[0]} (${formatShortDate(iso)})`
}

function clientStatusClass(status) {
  return status === 'Non-active' ? 'is-inactive' : 'is-active'
}

function formatDashDate(val) {
  if (!val) return '—'
  const iso = String(val).slice(0, 10)
  const parts = iso.split('-')
  if (parts.length !== 3) return iso
  return `${parts[1]}-${parts[2]}-${parts[0]}`
}

function formatSex(sex) {
  if (sex === 'M') return 'Male'
  if (sex === 'F') return 'Female'
  return sex || '—'
}

function initialLetter(name) {
  return String(name || '?').trim().charAt(0).toUpperCase() || '?'
}

async function loadClients() {
  loading.value = true
  try {
    const res = await clientsApi.list({
      q: search.value || undefined,
      page: page.value,
      per_page: 10,
    })
    clients.value = res.data || []
    Object.assign(meta, res.meta || {
      current_page: 1,
      last_page: 1,
      per_page: 10,
      total: clients.value.length,
      from: clients.value.length ? 1 : 0,
      to: clients.value.length,
    })
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to load client records.',
    })
  } finally {
    loading.value = false
  }
}

function debouncedLoad() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    page.value = 1
    loadClients()
  }, 240)
}

function goToPage(p) {
  if (p < 1 || p > meta.last_page) return
  page.value = p
  loadClients()
}

async function openClient(id) {
  try {
    const res = await clientsApi.get(id)
    selectedClient.value = res.data
    detailSection.value = 'animals'
    expandedCategory.value = null
    expandedReportId.value = null
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to open client profile.',
    })
  }
}

function closeClientDetail() {
  selectedClient.value = null
  detailSection.value = 'animals'
  expandedCategory.value = null
  expandedReportId.value = null
  loadClients()
}

function openPendingSection() {
  detailSection.value = 'pending'
  pendingCatOpen.pet = true
  pendingCatOpen.livestock = true
}

function toggleReport(id) {
  expandedReportId.value = expandedReportId.value === id ? null : id
}

function openPetDocModal(animal) {
  docAnimal.value = animal
  petDocModalOpen.value = true
}

function toggleCategory(cat) {
  expandedCategory.value = expandedCategory.value === cat ? null : cat
}

function openCreateClient() {
  Object.assign(addClientForm, {
    name: '',
    contact: '',
    sex: 'M',
    barangay: 'Apokon',
    birthday: '',
    address: 'Apokon, Tagum City, Davao del Norte',
  })
  addClientDialog.value = true
}

async function createClient() {
  saving.value = true
  try {
    await clientsApi.create({ ...addClientForm })
    addClientDialog.value = false
    $q.notify({ type: 'positive', message: 'Client record created.' })
    await loadClients()
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to create client.',
    })
  } finally {
    saving.value = false
  }
}

function openEditClient() {
  if (!selectedClient.value) return
  Object.assign(editClientForm, {
    id: selectedClient.value.id,
    client_code: selectedClient.value.client_code || '',
    name: selectedClient.value.name || '',
    contact: selectedClient.value.contact || '',
    registered_at: selectedClient.value.registered_at || selectedClient.value.created_at || '',
    address: selectedClient.value.address || '',
    status: selectedClient.value.status || 'Active',
  })
  editClientDialog.value = true
}

async function saveEditClient() {
  if (!editClientForm.id) return
  saving.value = true
  try {
    await clientsApi.update(editClientForm.id, {
      name: editClientForm.name,
      contact: editClientForm.contact,
      address: editClientForm.address,
      status: editClientForm.status,
    })
    editClientDialog.value = false
    $q.notify({ type: 'positive', message: 'Client information updated.' })
    await openClient(editClientForm.id)
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to update client.',
    })
  } finally {
    saving.value = false
  }
}

function openAddAnimalModal(defaultCat = 'pet') {
  Object.assign(animalForm, {
    category: defaultCat,
    name: '',
    species: '',
    breed: '',
    sex: '',
    color: '',
    birthday: '',
    head_count: 1,
  })
  animalPhotoFile.value = null
  animalPhotoPreview.value = ''
  animalDialog.value = true
}

function switchAnimalCategory(cat) {
  if (animalForm.category === cat) return
  animalForm.category = cat
  animalForm.species = ''
}

function onAnimalPhotoPicked(e) {
  const file = e.target.files?.[0]
  if (!file) return
  animalPhotoFile.value = file
  const reader = new FileReader()
  reader.onload = () => {
    animalPhotoPreview.value = String(reader.result || '')
  }
  reader.readAsDataURL(file)
}

async function saveAnimal() {
  if (!selectedClient.value) return
  saving.value = true
  try {
    const fd = new FormData()
    fd.append('category', animalForm.category)
    fd.append('name', animalForm.name)
    fd.append('species', animalForm.species)
    fd.append('breed', animalForm.breed)
    fd.append('sex', animalForm.sex)
    if (animalForm.color) fd.append('color', animalForm.color)
    if (animalForm.birthday) fd.append('birthday', animalForm.birthday)
    if (animalForm.category === 'livestock') {
      fd.append('head_count', String(animalForm.head_count || 1))
    }
    fd.append('animal_code', previewAnimalCode.value)
    if (animalPhotoFile.value) {
      fd.append('photo', animalPhotoFile.value)
    }

    await clientsApi.addAnimal(selectedClient.value.id, fd)
    animalDialog.value = false
    expandedCategory.value = animalForm.category
    $q.notify({ type: 'positive', message: 'Animal registered.' })
    await openClient(selectedClient.value.id)
    expandedCategory.value = animalForm.category
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to save animal.',
    })
  } finally {
    saving.value = false
  }
}

async function approvePendingAnimal(pa, fromModal = false) {
  saving.value = true
  try {
    await clientsApi.approveAnimal(pa.id)
    if (fromModal) {
      petDocModalOpen.value = false
      petCardModalOpen.value = false
    }
    $q.notify({ type: 'positive', message: `${pa.name} approved.` })
    const res = await clientsApi.get(selectedClient.value.id)
    selectedClient.value = res.data
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to approve document.',
    })
  } finally {
    saving.value = false
  }
}

function rejectPendingAnimal(pa, fromModal = false) {
  $q.dialog({
    title: `Reject ${pa.name}?`,
    message: 'Enter a reason for rejecting this registration document:',
    prompt: {
      model: 'Incomplete document',
      type: 'text',
    },
    cancel: true,
    persistent: true,
  }).onOk(async (reason) => {
    saving.value = true
    try {
      await clientsApi.rejectAnimal(pa.id, reason || 'Incomplete document')
      if (fromModal) {
        petDocModalOpen.value = false
        petCardModalOpen.value = false
      }
      $q.notify({ type: 'warning', message: `${pa.name} rejected.` })
      const res = await clientsApi.get(selectedClient.value.id)
      selectedClient.value = res.data
    } catch (err) {
      $q.notify({
        type: 'negative',
        message: err.response?.data?.message || 'Unable to reject document.',
      })
    } finally {
      saving.value = false
    }
  })
}

function openAnimalDetail(animal) {
  activeAnimal.value = animal
  animalDetailOpen.value = true
}

function openClinicalModal() {
  clinicalForm.animal_id = approvedAllAnimals.value[0]?.id || null
  clinicalForm.program = 'v'
  clinicalForm.service_date = new Date().toISOString().slice(0, 10)
  clinicalForm.treatment_type = ''
  clinicalForm.batch_lot_no = ''
  clinicalForm.handled_by = ''
  clinicalDialog.value = true
}

function openClinicalModalForAnimal(animalId) {
  openClinicalModal()
  clinicalForm.animal_id = animalId
}

async function saveClinical() {
  if (!selectedClient.value || !clinicalForm.animal_id) return
  saving.value = true
  try {
    await clientsApi.addClinicalRecord(selectedClient.value.id, { ...clinicalForm })
    clinicalDialog.value = false
    $q.notify({ type: 'positive', message: 'Clinical record saved.' })
    const prevAnimalId = activeAnimal.value?.id
    const prevCat = expandedCategory.value
    await openClient(selectedClient.value.id)
    expandedCategory.value = prevCat
    if (prevAnimalId) {
      const updated = (selectedClient.value.animals || []).find((a) => a.id === prevAnimalId)
      if (updated) activeAnimal.value = updated
    }
  } catch (err) {
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Unable to save clinical record.',
    })
  } finally {
    saving.value = false
  }
}

onMounted(loadClients)

onUnmounted(() => {
  clearTimeout(searchTimer)
})
</script>

<style scoped>
.clients-page {
  --cl-green: #0f6534;
  --cl-green-dark: #13512b;
  --cl-line: #d4e0d8;
  --cl-ink: #17271e;
  --cl-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, -apple-system, sans-serif;
  color: var(--cl-ink);
  padding: 20px 24px 16px;
  background: #f6f9f7;
}

.clients-page.is-list-view {
  height: calc(var(--vrms-vh, 100vh) - 34px);
  min-height: 460px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.cl-accent-bar {
  width: 24px;
  height: 2px;
  background: #7c3aed;
  border-radius: 99px;
  margin-bottom: 4px;
}

.cl-back-link {
  background: none;
  border: 0;
  padding: 0;
  margin-bottom: 10px;
  font: 700 13px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--cl-green);
  cursor: pointer;
}

.cl-back-link:hover {
  text-decoration: underline;
}

.cl-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 14px;
  flex: none;
}

.cl-detail-head {
  align-items: center;
}

.cl-head h1 {
  margin: 0;
  font-size: 31px;
  line-height: 1.1;
  font-weight: 800;
  color: var(--cl-green);
  letter-spacing: -0.02em;
}

.cl-head p {
  margin: 4px 0 0;
  font-size: 13px;
  color: var(--cl-mut);
}

.cl-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.cl-btn {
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

.cl-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.cl-btn-sm {
  height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  font-size: 12.5px;
}

.cl-btn-xs {
  height: 30px;
  padding: 0 11px;
  border-radius: 8px;
  font-size: 12px;
}

.cl-btn-primary {
  background: var(--cl-green);
  color: #fff;
}

.cl-btn-primary:hover:not(:disabled) {
  background: var(--cl-green-dark);
}

.cl-btn-outline {
  background: #fff;
  color: var(--cl-green);
  border-color: var(--cl-line);
}

.cl-btn-outline:hover:not(:disabled) {
  border-color: var(--cl-green);
  background: #edf6f0;
}

.cl-btn-danger {
  background: #9f2d27;
  color: #fff;
}

.cl-btn-danger-outline {
  background: #fff;
  color: #b4231a;
  border-color: #e4a19d;
}

/* Search Bar */
.cl-search-block {
  flex: none;
  margin-bottom: 12px;
}

.cl-search-title {
  font-size: 15px;
  font-weight: 800;
  color: var(--cl-green-dark);
  margin-bottom: 6px;
}

.cl-search-input {
  width: 100%;
  height: 42px;
  padding: 0 14px;
  border-radius: 12px;
  border: 1px solid var(--cl-line);
  background: #fff;
  font: 500 13.5px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--cl-ink);
  outline: none;
}

.cl-search-input:focus {
  border-color: var(--cl-green);
}

/* Main Table Card */
.cl-table-card {
  flex: 1 1 0%;
  min-height: 170px;
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid var(--cl-line);
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 90, 44, 0.04);
}

.cl-table-scroll {
  flex: 1 1 0%;
  min-height: 0;
  overflow: auto;
  scrollbar-width: thin;
  scrollbar-color: #9bb1a3 #eef3ef;
}

.cl-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.cl-table thead th {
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
  padding: 12px 14px;
  border-bottom: 1px solid #d1e2d7;
  white-space: nowrap;
}

.cl-table tbody td {
  padding: 12px 14px;
  border-bottom: 1px solid #edf2ee;
  vertical-align: middle;
  color: #1f2d25;
}

.cl-row {
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.cl-row:hover {
  background: #f5faf7;
}

.cl-row:last-child td {
  border-bottom: 0;
}

.cl-empty-cell {
  text-align: center;
  padding: 28px 16px !important;
  color: var(--cl-mut);
  font-weight: 600;
}

.col-mono {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.col-name {
  font-weight: 800;
  color: var(--cl-green-dark);
}

.col-addr {
  max-width: 280px;
}

.col-count {
  font-weight: 700;
}

.col-arrow {
  text-align: right;
  font-size: 17px;
  font-weight: 700;
  color: var(--cl-mut);
}

.cl-status-pill {
  display: inline-flex;
  align-items: center;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 700;
  white-space: nowrap;
}

.cl-status-pill.is-active {
  background: #d1fae5;
  color: #065f46;
}

.cl-status-pill.is-inactive {
  background: #e5e7eb;
  color: #4b5563;
}

/* Pagination Footer */
.cl-footer {
  flex: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 10px;
}

.cl-footer-info {
  font-size: 12.5px;
  color: var(--cl-mut);
}

.cl-footer-info strong {
  color: var(--cl-ink);
}

.cl-pager {
  display: flex;
  align-items: center;
  gap: 6px;
}

.cl-page-btn,
.cl-page-num {
  height: 34px;
  border-radius: 10px;
  border: 1px solid var(--cl-line);
  background: #fff;
  color: var(--cl-ink);
  font: 600 12.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.cl-page-btn {
  padding: 0 12px;
}

.cl-page-num {
  min-width: 34px;
  padding: 0 10px;
}

.cl-page-num.active {
  background: var(--cl-green);
  border-color: var(--cl-green);
  color: #fff;
  font-weight: 700;
}

.cl-page-btn:disabled,
.cl-page-num:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Client Detail View */
.cd-title-wrap {
  display: flex;
  align-items: center;
  gap: 14px;
}

.cd-avatar-box {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: #e2ede6;
  color: var(--cl-green);
  display: grid;
  place-items: center;
  flex: none;
}

.cd-avatar-box svg {
  width: 24px;
  height: 24px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.8;
  stroke-linecap: round;
}

.cd-name-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.cd-sub {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--cl-mut);
}

.cd-summary-card {
  background: #e9f2ec;
  border: 1px solid #d1e0d6;
  border-radius: 14px;
  padding: 20px 24px;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px 28px;
  margin-bottom: 20px;
}

.cd-summary-cell {
  display: grid;
  gap: 4px;
}

.cd-span-2 {
  grid-column: span 2;
}

.cd-label {
  display: block;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: var(--cl-mut);
}

.cd-val {
  font-size: 14.5px;
  font-weight: 800;
  color: var(--cl-green-dark);
}

.cd-animals-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.cd-animals-bar h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 800;
  color: var(--cl-green-dark);
}

.cd-animals-bar p {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--cl-mut);
}

.cd-animals-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.cd-badge-count {
  display: inline-grid;
  place-items: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: #fde68a;
  color: #92400e;
  font-size: 11px;
  font-weight: 800;
}

.cd-categories {
  display: grid;
  gap: 12px;
}

.cd-cat-card {
  background: #e9f2ec;
  border: 1px solid #d1e0d6;
  border-radius: 14px;
  overflow: hidden;
}

.cd-cat-trigger {
  width: 100%;
  background: transparent;
  border: 0;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  cursor: pointer;
  text-align: left;
}

.cd-cat-trigger:hover {
  background: rgba(15, 101, 52, 0.04);
}

.cd-cat-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cd-cat-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #fff;
  color: #3f3d56;
  display: grid;
  place-items: center;
  box-shadow: 0 1px 4px rgba(15, 90, 44, 0.06);
}

.cd-cat-icon.is-livestock {
  color: #b45309;
}

.cd-cat-icon svg {
  width: 20px;
  height: 20px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.cd-cat-left strong {
  display: block;
  font-size: 14.5px;
  font-weight: 800;
  color: var(--cl-green-dark);
}

.cd-cat-left span {
  font-size: 12px;
  color: var(--cl-mut);
}

.cd-chevron {
  font-size: 18px;
  font-weight: 700;
  color: var(--cl-mut);
  transition: transform 0.16s ease;
}

.cd-chevron.is-rotated {
  transform: rotate(90deg);
}

.cd-cat-body {
  padding: 0 18px 16px;
}

.cd-cat-empty {
  text-align: center;
  padding: 16px;
  border-radius: 12px;
  background: #f5f9f6;
  color: var(--cl-mut);
  font-size: 13px;
  font-weight: 600;
}

.cd-animal-grid {
  display: grid;
  gap: 8px;
}

.cd-animal-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 11px 14px;
  border-radius: 12px;
  background: #fff;
  border: 1px solid #d5e2d9;
}

.cd-animal-main {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  min-width: 0;
  cursor: pointer;
}

.cd-animal-thumb {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: #dfeee4;
  color: var(--cl-green);
  font-weight: 800;
  display: grid;
  place-items: center;
  overflow: hidden;
  flex: none;
}

.cd-animal-thumb.is-livestock {
  background: #fef3c7;
  color: #b45309;
}

.cd-animal-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cd-animal-title {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.cd-animal-meta {
  font-size: 12px;
  color: var(--cl-mut);
  margin-top: 2px;
}

.cd-code-tag,
.cd-head-tag,
.cd-neutered-tag {
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
}

.cd-code-tag {
  background: #eef4f0;
  color: var(--cl-green-dark);
}

.cd-head-tag {
  background: #fef3c7;
  color: #92400e;
}

.cd-neutered-tag {
  background: #fce7f3;
  color: #9d174d;
}

/* Modals */
.cl-modal {
  --cl-green: #0f6534;
  --cl-green-dark: #13512b;
  --cl-line: #d4e0d8;
  --cl-ink: #17271e;
  --cl-mut: #5c7064;
  font-family: Figtree, Poppins, system-ui, -apple-system, sans-serif;
  color: var(--cl-ink);
  width: 520px;
  max-width: 94vw;
  background: #fff;
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 24px 56px rgba(10, 32, 18, 0.25);
}

.cl-modal-wide {
  width: 680px;
}

.cl-modal-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 16px;
}

.cl-modal-head h3 {
  margin: 0;
  font-size: 19px;
  font-weight: 800;
  color: var(--cl-green-dark);
}

.cl-modal-head p {
  margin: 3px 0 0;
  font-size: 12.5px;
  color: var(--cl-mut);
}

.cl-modal-close {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--cl-line);
  background: #fff;
  color: var(--cl-mut);
  cursor: pointer;
}

.cl-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.cl-span-2 {
  grid-column: span 2;
}

.cl-field {
  display: grid;
  gap: 5px;
}

.cl-field span {
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 0.04em;
  color: var(--cl-mut);
}

.cl-field input,
.cl-field select {
  height: 40px;
  border-radius: 10px;
  border: 1px solid var(--cl-line);
  padding: 0 12px;
  font: 500 13.5px/1 Figtree, Poppins, system-ui, sans-serif;
  color: var(--cl-ink);
  background: #fff;
}

.cl-field input.is-readonly {
  background: #dfeae2;
  color: #364b3e;
  font-weight: 600;
}

.cl-modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 18px;
}

/* Add Animal Photo & Category Toggle */
.am-photo-row {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 14px;
}

.am-photo-preview {
  width: 64px;
  height: 64px;
  border-radius: 14px;
  background: #e5efe8;
  border: 1px solid #cfe0d5;
  color: #4b4768;
  display: grid;
  place-items: center;
  overflow: hidden;
  flex: none;
}

.am-photo-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.am-photo-preview svg {
  width: 26px;
  height: 26px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
}

.am-photo-meta {
  display: grid;
  gap: 3px;
}

.am-photo-meta strong {
  font-size: 13.5px;
  color: var(--cl-ink);
}

.am-photo-meta span {
  font-size: 12px;
  color: var(--cl-mut);
}

.am-upload-btn {
  width: fit-content;
  margin-top: 4px;
  height: 30px;
  padding: 0 12px;
  border-radius: 8px;
  border: 1px solid var(--cl-line);
  background: #fff;
  color: var(--cl-green-dark);
  font: 700 12px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.am-cat-toggle {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.am-cat-btn {
  height: 40px;
  border-radius: 10px;
  border: 1px solid var(--cl-line);
  background: #fff;
  color: var(--cl-ink);
  font: 700 13.5px/1 Figtree, Poppins, system-ui, sans-serif;
  cursor: pointer;
}

.am-cat-btn.active {
  background: var(--cl-green);
  border-color: var(--cl-green);
  color: #fff;
}

/* Pending & Reports Modals */
.pend-list {
  display: grid;
  gap: 10px;
}

.pend-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid var(--cl-line);
  background: #fffbeb;
}

.pend-actions {
  display: flex;
  gap: 8px;
}

.rep-sec-title {
  font-size: 12px;
  font-weight: 800;
  color: var(--cl-green-dark);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-bottom: 8px;
}

.rep-table-wrap {
  border: 1px solid var(--cl-line);
  border-radius: 12px;
  overflow: auto;
  max-height: 240px;
}

.rep-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
}

.rep-table th {
  background: #dfeee4;
  color: #175231;
  text-align: left;
  padding: 9px 12px;
  font-size: 10.5px;
  font-weight: 800;
}

.rep-table td {
  padding: 9px 12px;
  border-top: 1px solid #edf2ee;
}

/* Inline Reports & Pending Documents Section */
.cd-reports-list {
  display: grid;
  gap: 10px;
}

.cd-report-card {
  background: #fff;
  border: 1px solid var(--cl-line);
  border-radius: 14px;
  overflow: hidden;
}

.cd-report-trigger {
  width: 100%;
  background: transparent;
  border: 0;
  padding: 13px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  cursor: pointer;
  text-align: left;
}

.cd-report-trigger:hover {
  background: #f6faf7;
}

.cd-report-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cd-report-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #e1efe5;
  color: var(--cl-green);
  font-weight: 800;
  font-size: 13px;
  display: grid;
  place-items: center;
  flex: none;
}

.cd-report-left strong {
  display: block;
  font-size: 13.5px;
  font-weight: 800;
  color: var(--cl-ink);
}

.cd-report-left span {
  font-size: 12px;
  color: var(--cl-mut);
}

.cd-report-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.cd-rep-pill {
  padding: 3px 11px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
}

.cd-rep-pill.is-new {
  background: #fde2e1;
  color: #b91c1c;
}

.cd-rep-pill.is-progress {
  background: #fef3c7;
  color: #92400e;
}

.cd-rep-pill.is-resolved {
  background: #d1fae5;
  color: #065f46;
}

.cd-rep-chev {
  font-size: 15px;
  color: var(--cl-mut);
  transition: transform 0.16s ease;
}

.cd-rep-chev.is-rotated {
  transform: rotate(180deg);
}

.cd-report-body {
  padding: 0 18px 14px 64px;
  font-size: 12.5px;
  color: var(--cl-mut);
  line-height: 1.45;
}

.cd-pend-cat-wrap {
  background: #dfeae2;
  border: 1px solid #cedcd2;
  border-radius: 16px;
  overflow: hidden;
}

.cd-pend-cat-head {
  width: 100%;
  background: transparent;
  border: 0;
  padding: 13px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  cursor: pointer;
  text-align: left;
}

.cd-pend-cards {
  background: #f5f9f6;
  padding: 14px;
  display: grid;
  gap: 12px;
}

.cd-pend-animal-box {
  background: #fff;
  border: 1px solid var(--cl-line);
  border-radius: 14px;
  padding: 14px;
  display: grid;
  gap: 12px;
}

.cd-pend-animal-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.cd-pend-animal-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cd-pend-amber {
  padding: 2px 9px;
  border-radius: 999px;
  background: #fde68a;
  color: #92400e;
  font-size: 11px;
  font-weight: 700;
}

.cd-uptodate-pill {
  padding: 3px 10px;
  border-radius: 999px;
  background: #d1fae5;
  color: #065f46;
  font-size: 11px;
  font-weight: 700;
  white-space: nowrap;
}

.cd-doc-row {
  background: #e5efe8;
  border: 1px solid #d1e0d6;
  border-radius: 12px;
  padding: 12px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.cd-doc-left {
  display: flex;
  align-items: center;
  gap: 10px;
}

.cd-doc-ico {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  background: #fff;
  display: grid;
  place-items: center;
  font-size: 16px;
}

.cd-pend-note {
  margin: 4px 0 0;
  font-size: 12px;
  color: var(--cl-mut);
}

/* Pet Information Document Modal (Image 3) */
.cl-modal-doc {
  width: 760px;
  max-width: 94vw !important;
  padding: 26px 28px 22px;
}

.cl-modal-card {
  width: 680px;
  max-width: 94vw !important;
  padding: 0;
  overflow: hidden;
}

.doc-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px 16px;
}

.doc-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.doc-lbl {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 6px;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.03em;
  color: var(--cl-mut);
  white-space: nowrap;
}

.doc-ro {
  padding: 2px 7px;
  border-radius: 999px;
  background: #e7f0ea;
  color: #4f6c5b;
  font-size: 8.5px;
  font-weight: 700;
  letter-spacing: 0.03em;
  flex-shrink: 0;
}

.doc-box {
  min-height: 44px;
  display: flex;
  align-items: center;
  padding: 10px 14px;
  border-radius: 11px;
  background: #eef5f0;
  border: 1px solid #d9e6de;
  color: var(--cl-ink);
  font-size: 13px;
  font-weight: 700;
  line-height: 1.3;
}

.doc-footer {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 22px;
  padding-top: 16px;
  border-top: 1px solid #edf2ee;
}

/* Pet Vaccination & Health Card Modal (Image 4) */
.pcard-banner {
  background: linear-gradient(135deg, #17348a, #2145b2);
  color: #fff;
  padding: 22px 26px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.pcard-left {
  display: flex;
  align-items: center;
  gap: 15px;
}

.pcard-avatar {
  width: 54px;
  height: 54px;
  border-radius: 13px;
  background: #fff;
  color: #17348a;
  font-size: 21px;
  font-weight: 800;
  display: grid;
  place-items: center;
  overflow: hidden;
  flex: none;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
}

.pcard-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.pcard-kicker {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.09em;
  opacity: 0.85;
}

.pcard-left h3 {
  margin: 3px 0;
  font-size: 23px;
  font-weight: 800;
  line-height: 1.1;
}

.pcard-left p {
  margin: 0;
  font-size: 12.5px;
  opacity: 0.92;
}

.pcard-qr-box {
  display: grid;
  justify-items: center;
  gap: 5px;
  flex: none;
}

.pcard-qr-svg {
  width: 60px;
  height: 60px;
  border-radius: 9px;
  padding: 4px;
  background: #fff;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.16);
}

.pcard-qr-box span {
  font-size: 9.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  opacity: 0.95;
}

.pcard-body {
  padding: 20px 26px 22px;
}

.pcard-sec-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.pcard-sec-head span {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: #1d40a8;
}

.pcard-sec-head small {
  font-size: 12px;
  font-weight: 600;
  color: var(--cl-mut);
}

.pcard-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
  table-layout: fixed;
}

.pcard-table th {
  text-align: left;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.04em;
  color: var(--cl-mut);
  padding: 8px 8px;
  border-bottom: 1px solid var(--cl-line);
}

.pcard-table td {
  padding: 10px 8px;
  border-bottom: 1px solid #eef3ef;
  color: var(--cl-ink);
}

.pcard-empty-td {
  padding: 10px 0 4px !important;
  border-bottom: 0 !important;
}

.pcard-empty-box {
  text-align: center;
  padding: 14px 16px;
  border-radius: 10px;
  background: #f5f9f6;
  border: 1px solid #e3ece6;
  color: var(--cl-mut);
  font-size: 12.5px;
  font-weight: 600;
}

.pcard-footer {
  padding: 14px 26px;
  background: #fafcfb;
  border-top: 1px solid #e8efe9;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.pcard-owner {
  display: flex;
  align-items: center;
  gap: 7px;
  flex-wrap: wrap;
  font-size: 12.5px;
  color: var(--cl-mut);
}

.pcard-dot {
  opacity: 0.6;
}

@media (max-width: 1100px), (max-height: 520px) {
  .clients-page.is-list-view {
    height: auto;
    min-height: 0;
    overflow: visible;
  }

  .cl-table-card {
    flex: none;
    max-height: 480px;
  }
}

@media (max-width: 720px) {
  .clients-page {
    padding: 16px;
  }

  .cl-head {
    flex-direction: column;
  }

  .cd-summary-card,
  .cl-form-grid,
  .doc-grid {
    grid-template-columns: 1fr;
  }

  .cd-span-2,
  .cl-span-2 {
    grid-column: span 1;
  }

  .cl-footer {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
