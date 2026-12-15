<template>
  <q-layout view="lHh Lpr lFf" class="vrms-shell">
    <!-- Left Sidebar Drawer -->
    <q-drawer
      v-model="drawerOpen"
      show-if-above
      :mini="miniState && $q.screen.gt.sm"
      :width="212"
      :mini-width="60"
      :breakpoint="1024"
      class="vrms-sidebar no-print"
    >
      <button
        type="button"
        class="vrms-sb-toggle gt-sm"
        :aria-label="miniState ? 'Expand sidebar' : 'Collapse sidebar'"
        :aria-expanded="!miniState"
        @click="toggleMini"
      >
        <q-icon
          :name="miniState ? 'chevron_right' : 'chevron_left'"
          size="18px"
        />
      </button>

      <div
        class="vrms-sidebar-content column full-height justify-between no-wrap"
      >
        <!-- Brand Header -->
        <div>
          <div class="vrms-brand row items-center no-wrap">
            <img class="vrms-brand-logo" :src="sidebarLogo" alt="" />
            <div v-if="!isMini" class="vrms-brand-copy overflow-hidden">
              <div class="text-weight-bold text-white">
                TAGUM CITY VETERINARY OFFICE
              </div>
              <div class="text-green-2">OFFICE PORTAL</div>
            </div>
          </div>

          <!-- Dynamic Permission-Filtered Nav -->
          <q-list padding class="vrms-nav-list">
            <template v-for="item in visibleNavItems" :key="item.id">
              <!-- Leaf item -->
              <q-item
                v-if="!item.children"
                clickable
                :to="item.to"
                active-class="vrms-nav-active"
                class="vrms-nav-item"
              >
                <q-item-section avatar>
                  <q-icon :name="item.icon" size="20px" />
                </q-item-section>
                <q-item-section v-if="!isMini">
                  {{ $t(item.labelKey) }}
                </q-item-section>
                <q-tooltip
                  v-if="isMini"
                  anchor="center right"
                  self="center left"
                >
                  {{ $t(item.labelKey) }}
                </q-tooltip>
              </q-item>

              <!-- Collapsible group when expanded -->
              <q-expansion-item
                v-else-if="!isMini"
                :icon="item.icon"
                :label="$t(item.labelKey)"
                :default-opened="isGroupActive(item)"
                header-class="vrms-nav-item"
                expand-icon-class="text-white"
              >
                <q-item
                  v-for="child in item.children"
                  :key="child.id"
                  clickable
                  :to="child.to"
                  active-class="vrms-nav-active"
                  class="vrms-nav-subitem"
                >
                  <q-item-section avatar>
                    <q-icon :name="child.icon" size="18px" />
                  </q-item-section>
                  <q-item-section>{{ $t(child.labelKey) }}</q-item-section>
                </q-item>
              </q-expansion-item>

              <!-- Group menu when collapsed mini-rail -->
              <q-item
                v-else
                clickable
                class="vrms-nav-item"
                :class="{ 'vrms-nav-active': isGroupActive(item) }"
              >
                <q-item-section avatar>
                  <q-icon :name="item.icon" size="20px" />
                </q-item-section>
                <q-menu anchor="center right" self="center left">
                  <q-list style="min-width: 200px">
                    <q-item-label header>{{ $t(item.labelKey) }}</q-item-label>
                    <q-item
                      v-for="child in item.children"
                      :key="child.id"
                      clickable
                      v-close-popup
                      :to="child.to"
                    >
                      <q-item-section avatar>
                        <q-icon
                          :name="child.icon"
                          size="18px"
                          color="primary"
                        />
                      </q-item-section>
                      <q-item-section>{{ $t(child.labelKey) }}</q-item-section>
                    </q-item>
                  </q-list>
                </q-menu>
              </q-item>
            </template>
          </q-list>
        </div>

        <!-- Bottom User Profile & Logout -->
        <div class="vrms-sb-footer q-pt-sm">
          <div class="vrms-user-card row items-center no-wrap q-pa-sm q-mb-xs">
            <q-avatar size="34px" color="green-9" text-color="white">
              {{ userInitials }}
            </q-avatar>
            <div v-if="!isMini" class="q-ml-sm overflow-hidden">
              <div class="text-white text-weight-bold text-caption ellipsis">
                {{ authStore.user?.name || 'Staff User' }}
              </div>
              <div class="text-green-2 text-caption ellipsis">
                {{ authStore.roleLabel }}
              </div>
            </div>
          </div>

          <q-item
            clickable
            class="vrms-nav-item vrms-logout-btn"
            @click="logoutConfirmOpen = true"
          >
            <q-item-section avatar>
              <q-icon name="logout" size="20px" />
            </q-item-section>
            <q-item-section v-if="!isMini">
              {{ $t('nav.logout') }}
            </q-item-section>
            <q-tooltip v-if="isMini" anchor="center right" self="center left">
              {{ $t('nav.logout') }}
            </q-tooltip>
          </q-item>
        </div>
      </div>
    </q-drawer>

    <!-- Main Page Content -->
    <q-page-container>
      <q-page>
        <router-view />
      </q-page>
    </q-page-container>

    <!-- Confirm Logout Dialog -->
    <ConfirmDialog
      v-model="logoutConfirmOpen"
      :title="$t('auth.logoutConfirmTitle')"
      :message="$t('auth.logoutConfirmBody')"
      :confirm-label="$t('auth.confirmLogout')"
      :cancel-label="$t('auth.cancel')"
      danger
      @confirm="performLogout"
    />
  </q-layout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useQuasar } from 'quasar'
import { useRoute, useRouter } from 'vue-router'
import sidebarLogo from '@/assets/logo-sidebar.png'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import { SUPER_ADMIN_NAV } from '@/portals/super-admin/nav.config'
import { useAuthStore } from '@/stores/authStore'

const SIDEBAR_MINI_KEY = 'vrms_sidebar_mini'

const $q = useQuasar()
const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const drawerOpen = ref(true)
const miniState = ref(localStorage.getItem(SIDEBAR_MINI_KEY) === 'true')
const logoutConfirmOpen = ref(false)
let expiryInterval = null

const isMini = computed(() => miniState.value && $q.screen.gt.sm)

const visibleNavItems = computed(() => {
  return SUPER_ADMIN_NAV.reduce((acc, item) => {
    if (item.children) {
      const allowedChildren = item.children.filter(c =>
        c.permission ? authStore.can(c.permission) : true
      )
      if (allowedChildren.length > 0) {
        acc.push({ ...item, children: allowedChildren })
      }
      return acc
    }
    if (!item.permission || authStore.can(item.permission)) {
      acc.push(item)
    }
    return acc
  }, [])
})

const userInitials = computed(() => {
  const parts = String(authStore.user?.name || 'TV')
    .trim()
    .split(/\s+/)
  return parts
    .slice(0, 2)
    .map(p => p[0]?.toUpperCase() || '')
    .join('')
})

function isGroupActive(group) {
  return Boolean(group.children?.some(c => route.path.startsWith(c.to)))
}

function toggleMini() {
  miniState.value = !miniState.value
  localStorage.setItem(SIDEBAR_MINI_KEY, String(miniState.value))
}

async function performLogout() {
  await authStore.logout('manual')
  router.replace('/login')
}

onMounted(() => {
  expiryInterval = setInterval(async () => {
    authStore.syncFromStorage()
    if (!authStore.isAuthenticated) {
      await authStore.logout('expired')
      router.replace('/login?expired=1')
    }
  }, 30000)
})

onBeforeUnmount(() => {
  if (expiryInterval) {
    clearInterval(expiryInterval)
    expiryInterval = null
  }
})
</script>

<style scoped lang="scss">
:global(.q-drawer__content.vrms-sidebar) {
  overflow: visible !important;
  background: #136c3a !important;
  color: #fff;
}

.vrms-sidebar-content {
  padding: 16px 14px;
}

.vrms-sb-toggle {
  position: absolute;
  top: 24px;
  right: -13px;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  border: 1px solid var(--vrms-line);
  background: var(--vrms-surface);
  color: #136c3a;
  display: grid;
  place-items: center;
  cursor: pointer;
  z-index: 30;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);

  &:hover {
    background: #e3f3e8;
  }
}

.vrms-brand {
  min-height: 42px;
  margin-bottom: 0;
  padding-bottom: 14px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.18);
  gap: 10px;
}

.vrms-brand-logo {
  width: 38px;
  height: 38px;
  flex: none;
  border-radius: 50%;
}

.vrms-brand-copy {
  min-width: 0;
  font-family: 'Poppins', system-ui, sans-serif;

  > div:first-child {
    font-size: 9.5px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: 0.01em;
  }

  > div:last-child {
    font-size: 9.5px;
    opacity: 0.8;
  }
}

.vrms-nav-list {
  display: grid;
  gap: 4px;

  :deep(.vrms-nav-item) {
    color: rgba(255, 255, 255, 0.92);
  }

  :deep(.q-item) {
    min-height: 36px;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 13px;
  }

  :deep(.q-item__section--avatar) {
    min-width: 26px;
    padding-right: 0;
  }

  :deep(.q-expansion-item__toggle-icon) {
    color: #fff;
  }
}

.vrms-nav-item {
  border-radius: 10px;
  color: rgba(255, 255, 255, 0.92);
  min-height: 36px;

  &:hover {
    background: rgba(255, 255, 255, 0.12);
  }
}

.vrms-nav-subitem {
  border-radius: 10px;
  color: rgba(255, 255, 255, 0.88);
  padding-left: 28px;
  min-height: 32px;

  &:hover {
    background: rgba(255, 255, 255, 0.12);
  }
}

.vrms-nav-active {
  background: rgba(255, 255, 255, 0.22) !important;
  color: #ffffff !important;
  font-weight: 600;
}

.vrms-sb-footer {
  border-top: 1px solid rgba(255, 255, 255, 0.15);
}

.vrms-user-card {
  border-radius: 10px;
  background: rgba(0, 0, 0, 0.14);
}
</style>
