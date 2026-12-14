<template>
  <q-layout view="lHh Lpr lFf" class="bg-vrms">
    <q-drawer
      show-if-above
      :mini="ui.sidebarMini"
      :width="248"
      :mini-width="72"
      bordered
      class="bg-white text-dark no-print"
    >
      <div class="column full-height justify-between">
        <div>
          <!-- Brand header -->
          <div class="row items-center justify-between q-px-md q-py-md" style="border-bottom: 1px solid var(--vrms-line)">
            <div v-show="!ui.sidebarMini" class="row items-center no-wrap q-gutter-sm">
              <img :src="sealImg" alt="CVO Seal" style="width: 36px; height: 36px; object-fit: contain" />
              <div>
                <div class="text-caption text-weight-bold text-primary" style="letter-spacing: 0.06em; line-height: 1.1">
                  CITY VETERINARY
                </div>
                <div class="text-caption text-grey-7" style="font-size: 11px">Tagum City · VRMS</div>
              </div>
            </div>
            <q-btn
              flat
              round
              dense
              size="sm"
              :icon="ui.sidebarMini ? 'chevron_right' : 'chevron_left'"
              :title="ui.sidebarMini ? 'Expand menu' : 'Collapse menu'"
              @click="ui.toggleSidebar()"
            />
          </div>

          <!-- Navigation -->
          <q-list padding class="q-px-sm q-gutter-y-xs">
            <q-item
              v-for="item in primaryLinks"
              :key="item.to"
              clickable
              :to="item.to"
              active-class="vrms-nav-active"
              class="rounded-borders"
            >
              <q-item-section avatar style="min-width: 34px">
                <q-icon :name="item.icon" size="20px" />
              </q-item-section>
              <q-item-section>
                <q-item-label class="text-weight-medium" style="font-size: 13px">{{ item.label }}</q-item-label>
              </q-item-section>
              <q-tooltip v-if="ui.sidebarMini" anchor="center right" self="center left">{{ item.label }}</q-tooltip>
            </q-item>

            <!-- Reports group -->
            <q-expansion-item
              v-if="!ui.sidebarMini"
              v-model="reportsOpen"
              icon="description"
              label="Reports"
              dense
              header-class="rounded-borders text-weight-medium"
              style="font-size: 13px"
            >
              <q-list dense class="q-pl-md q-gutter-y-xs q-mt-xs">
                <q-item clickable :to="{ path: '/reports', query: { prog: 'v' } }" active-class="vrms-nav-active" class="rounded-borders">
                  <q-item-section><q-item-label style="font-size: 12.5px">Vaccination</q-item-label></q-item-section>
                </q-item>
                <q-item clickable :to="{ path: '/reports', query: { prog: 'l' } }" active-class="vrms-nav-active" class="rounded-borders">
                  <q-item-section><q-item-label style="font-size: 12.5px">Livestock</q-item-label></q-item-section>
                </q-item>
                <q-item clickable :to="{ path: '/reports', query: { prog: 'c' } }" active-class="vrms-nav-active" class="rounded-borders">
                  <q-item-section><q-item-label style="font-size: 12.5px">Castration</q-item-label></q-item-section>
                </q-item>
              </q-list>
            </q-expansion-item>
            <q-item v-else clickable to="/reports" active-class="vrms-nav-active" class="rounded-borders">
              <q-item-section avatar style="min-width: 34px"><q-icon name="description" size="20px" /></q-item-section>
              <q-tooltip anchor="center right" self="center left">Reports</q-tooltip>
            </q-item>

            <!-- Settings group -->
            <q-expansion-item
              v-if="!ui.sidebarMini"
              v-model="settingsOpen"
              icon="settings"
              label="Settings"
              dense
              header-class="rounded-borders text-weight-medium"
              style="font-size: 13px"
            >
              <q-list dense class="q-pl-md q-gutter-y-xs q-mt-xs">
                <q-item v-if="auth.can('us', 'view')" clickable to="/users" active-class="vrms-nav-active" class="rounded-borders">
                  <q-item-section><q-item-label style="font-size: 12.5px">User Management</q-item-label></q-item-section>
                </q-item>
                <q-item v-if="auth.can('au', 'view')" clickable to="/audit-log" active-class="vrms-nav-active" class="rounded-borders">
                  <q-item-section><q-item-label style="font-size: 12.5px">Audit Log</q-item-label></q-item-section>
                </q-item>
              </q-list>
            </q-expansion-item>
          </q-list>
        </div>

        <!-- User badge & logout -->
        <div class="q-pa-sm" style="border-top: 1px solid var(--vrms-line)">
          <div class="row items-center justify-between q-pa-xs rounded-borders bg-grey-1">
            <div class="row items-center no-wrap q-gutter-sm" style="min-width: 0">
              <q-avatar size="32px" color="primary" text-color="white" class="text-weight-bold">
                {{ initials }}
              </q-avatar>
              <div v-show="!ui.sidebarMini" style="min-width: 0">
                <div class="text-caption text-weight-bold ellipsis">{{ auth.user?.name || 'Head Admin' }}</div>
                <div class="text-caption text-grey-7 ellipsis" style="font-size: 11px">
                  {{ auth.user?.role_label || 'Head admin' }}
                </div>
              </div>
            </div>
            <q-btn
              flat
              round
              dense
              size="sm"
              icon="logout"
              color="grey-7"
              title="Log out"
              @click="logoutDialog = true"
            />
          </div>
        </div>
      </div>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>

    <!-- Confirm Logout Dialog -->
    <q-dialog v-model="logoutDialog">
      <q-card style="width: min(400px, 92vw); border-radius: 14px" class="q-pa-md text-center">
        <q-card-section>
          <div class="text-h6 text-weight-bold text-primary">Confirm logout</div>
          <div class="text-body2 text-grey-7 q-mt-xs">Are you sure you want to log out of your account?</div>
        </q-card-section>
        <q-card-actions class="row q-gutter-sm q-px-md q-pb-sm">
          <q-btn outline color="grey-7" no-caps class="col" label="Cancel" v-close-popup />
          <q-btn unelevated color="primary" no-caps class="col" label="Log out" :loading="loggingOut" @click="doLogout" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-layout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import sealImg from '@/assets/cvo-seal.png'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const reportsOpen = ref(true)
const settingsOpen = ref(true)
const logoutDialog = ref(false)
const loggingOut = ref(false)

const primaryLinks = [
  { label: 'Dashboard', to: '/dashboard', icon: 'dashboard' },
  { label: 'Heat Map', to: '/heat-map', icon: 'local_fire_department' },
  { label: 'Reported Incidents', to: '/incidents', icon: 'warning_amber' },
  { label: 'Bookings', to: '/bookings', icon: 'event_available' },
  { label: 'Events', to: '/events', icon: 'calendar_month' },
  { label: 'Stocks', to: '/stocks', icon: 'inventory_2' },
  { label: 'Client Records', to: '/clients', icon: 'folder_shared' },
]

const initials = computed(() => {
  const name = auth.user?.name || 'HA'
  return name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase()
})

async function doLogout() {
  loggingOut.value = true
  try {
    await auth.logout()
    logoutDialog.value = false
    router.push('/login')
  } finally {
    loggingOut.value = false
  }
}
</script>

<style scoped>
.vrms-nav-active {
  background: #e8f3ec !important;
  color: #0f5a2c !important;
  font-weight: 700;
}
</style>
