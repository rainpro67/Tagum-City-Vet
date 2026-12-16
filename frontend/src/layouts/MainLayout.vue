<template>
  <div class="vrms-fit" :style="fitStyle">
    <div class="vrms-shell" :class="{ 'shell-dashboard': route.name === 'dashboard' }">
      <div class="vrms-row" :class="{ 'dashboard-row': route.name === 'dashboard' }">
        <aside id="sb" class="sb no-print" :class="{ mini: mini || compact }">
          <button
            v-if="!compact"
            id="sbTg"
            type="button"
            class="sb-tg"
            :aria-label="mini ? 'Expand menu' : 'Collapse menu'"
            :aria-expanded="String(!mini && !compact)"
            :title="mini ? 'Expand menu' : 'Collapse menu'"
            @click="setMini(!mini, true)"
          >&#8249;</button>

          <div class="lg">
            <img class="lgi" :src="logoUrl" width="42" height="42" alt="City Veterinary Office, Tagum City">
            <div><b>TAGUM CITY<br>VETERINARY OFFICE</b><small>OFFICE PORTAL</small></div>
          </div>

          <nav aria-label="Main">
            <router-link to="/dashboard" active-class="on" exact-active-class="on" :title="navTitle('Dashboard')">
              <svg class="i" viewBox="0 0 16 16"><rect x="1.5" y="1.5" width="5" height="5"/><rect x="9.5" y="1.5" width="5" height="5"/><rect x="1.5" y="9.5" width="5" height="5"/><rect x="9.5" y="9.5" width="5" height="5"/></svg>Dashboard</router-link>

            <div class="mapnav">
              <button
                id="mapNav"
                type="button"
                title="Heat Map"
                aria-label="Heat Map"
                :class="{ on: route.name === 'heat-map' }"
                @click="router.push({ name: 'heat-map' })"
              >
                <svg class="i" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1.5c.5 2.5 3.5 3.8 3.5 7a3.5 3.5 0 0 1-7 0c0-1.3.6-2.1 1.2-2.8.3 1 .8 1.4 1.3 1.6C6.6 5.3 7 3.3 8 1.5z"/></svg>Heat Map</button>
            </div>

            <router-link to="/incidents" class="ri-l" active-class="on" :title="navTitle('Incidents')">
              <svg class="i" viewBox="0 0 16 16"><path d="M8 2.2 1.6 13.2a1 1 0 0 0 .87 1.5h11.06a1 1 0 0 0 .87-1.5z"/><path d="M8 6.3v3.2"/><path d="M8 11.9h.01"/></svg>Incidents</router-link>
            <router-link to="/bookings" active-class="on" :title="navTitle('Bookings')">
              <svg class="i" viewBox="0 0 16 16"><rect x="3" y="2.5" width="10" height="12" rx="1.5"/><path d="M6 2.5V1.5h4v1M5.5 8.5l2 2 3-3.5"/></svg>Bookings</router-link>
            <router-link to="/events" class="ev-l" active-class="on" :title="navTitle('Events')">
              <svg class="i" viewBox="0 0 16 16"><rect x="1.5" y="3" width="13" height="11.5" rx="1.5"/><path d="M1.5 6.5h13M5 1.5v3M11 1.5v3"/></svg>Events</router-link>
            <router-link to="/stocks" active-class="on" :title="navTitle('Stocks')">
              <svg class="i" viewBox="0 0 16 16"><path d="M2 5l6-3 6 3v6l-6 3-6-3z"/><path d="M2 5l6 3 6-3M8 8v6"/></svg>Stocks</router-link>
            <router-link to="/clients" active-class="on" :title="navTitle('Client Records')">
              <svg class="i" viewBox="0 0 16 16"><path d="M1.5 3.5h4.5l1.5 2h7v8h-13z"/></svg>Client Records</router-link>

            <a
              id="rpg"
              href="#reports"
              class="grp"
              :class="{ open: groups.reports }"
              :aria-expanded="String(groups.reports)"
              aria-controls="rpsub"
              :title="navTitle('Reports')"
              @click.prevent="onGroup('reports')"
            >
              <svg class="i" viewBox="0 0 16 16"><path d="M4 1.5h5l3 3v10H4z"/><path d="M9 1.5v3h3"/></svg>Reports<span class="chev">⌄</span></a>
            <div id="rpsub" class="sub" :class="{ open: groups.reports }">
              <a href="#reports" :class="{ on: isProgram('v') }" @click.prevent="goReport('v')">
                <svg class="i" viewBox="0 0 16 16"><path d="M10.5 2l3.5 3.5M9.2 3.3l3.5 3.5-6.2 6.2H3.2V9.5z"/><path d="M2 14l2-2M7 8.5l1.5 1.5"/></svg>Vaccination report</a>
              <a href="#reports" :class="{ on: isProgram('c') }" @click.prevent="goReport('c')">
                <svg class="i" viewBox="0 0 16 16"><circle cx="4" cy="4" r="1.8"/><circle cx="4" cy="12" r="1.8"/><path d="M5.5 5l8 6.5M5.5 11l8-6.5"/></svg>Castration report</a>
              <a href="#reports" :class="{ on: isProgram('l') }" @click.prevent="goReport('l')">
                <svg class="i" viewBox="0 0 16 16"><path d="M3 5C1.5 5 1 3.5 1 2.5M13 5c1.5 0 2-1.5 2-2.5"/><path d="M4 4h8v6a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3z"/><path d="M6.5 8.2h.01M9.5 8.2h.01"/></svg>Livestock report</a>
            </div>

            <a
              id="st"
              href="#settings"
              class="grp"
              :class="{ open: groups.settings }"
              :aria-expanded="String(groups.settings)"
              aria-controls="stsub"
              :title="navTitle('Settings')"
              @click.prevent="onGroup('settings')"
            >
              <svg class="i" viewBox="0 0 16 16"><circle cx="8" cy="8" r="2.5"/><path d="M8 1v2.5M8 12.5V15M1 8h2.5M12.5 8H15M3 3l1.8 1.8M11.2 11.2L13 13M13 3l-1.8 1.8M4.8 11.2L3 13"/></svg>Settings<span class="chev">⌄</span></a>
            <div id="stsub" class="sub" :class="{ open: groups.settings }">
              <router-link to="/audit-log" active-class="on">
                <svg class="i" viewBox="0 0 16 16"><rect x="3.5" y="2.5" width="9" height="12" rx="1.5"/><path d="M6 2.5V1.5h4v1M5.5 7h5M5.5 10h5"/></svg>Audit Log</router-link>
              <router-link to="/users" active-class="on">
                <svg class="i" viewBox="0 0 16 16"><circle cx="6" cy="5" r="2"/><path d="M2 13c0-2.5 2-4 4-4s4 1.5 4 4"/><circle cx="11.5" cy="5.5" r="1.5"/><path d="M11 9c2 0 3.5 1.2 3.5 3.5"/></svg>User Management</router-link>
            </div>
          </nav>

          <div class="me">
            <i></i>
            <div><span id="un">{{ userName }}</span><small id="ur">{{ userRole }}</small></div>
          </div>
          <a id="lo" class="lo" href="#" @click.prevent="openLogout">⇥ Logout</a>
        </aside>

        <div class="ct" :class="{ 'ct-dashboard': route.name === 'dashboard' || route.name === 'heat-map', 'ct-incidents': route.name === 'incidents' || route.name === 'bookings' || route.name === 'events' || route.name === 'clients' || route.name === 'reports' }">
          <q-layout view="lHh Lpr lFf" style="min-height: 100%">
            <q-page-container>
              <router-view />
            </q-page-container>
          </q-layout>
        </div>
      </div>
    </div>

    <!-- logout confirmation (same card as the HTML version) -->
    <div
      v-if="logoutOpen"
      id="lgo"
      class="lgo"
      role="dialog"
      aria-modal="true"
      aria-labelledby="lgot"
      @click.self="logoutOpen = false"
    >
      <div class="lgo-card">
        <div class="lgo-ic">&#8677;</div>
        <h3 id="lgot">Confirm Logout</h3>
        <p>Are you sure you want to log out of your account?</p>
        <div class="lgo-bt">
          <button id="lgoNo" type="button" @click="logoutOpen = false">Cancel</button>
          <button id="lgoYes" ref="yesBtn" type="button" class="ok" @click="logout">Confirm</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, provide, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import logoUrl from '@/assets/cvo-seal.png'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

/* ---------- fit to screen ----------
   The HTML laid every page out at a constant design size (1560 x 880) and scaled it to the
   window, so the navigation is the same size and position on every screen.
   Set FIT_TO_SCREEN to false for a normal full-window layout. */
const FIT_TO_SCREEN = true
const FIT = { w: 1560, h: 880 }
const box = reactive({ k: 1, w: 0, h: 0 })
const compact = computed(() => box.w <= 820)

function fit () {
  if (typeof window === 'undefined') return
  const W = window.innerWidth
  const H = window.innerHeight
  const responsivePage = ['dashboard', 'heat-map', 'incidents', 'bookings', 'events', 'clients', 'reports'].includes(route.name)
  const k = FIT_TO_SCREEN && !responsivePage ? Math.min(W / FIT.w, H / FIT.h) : 1
  box.k = k
  box.w = W / k
  box.h = H / k
}

const fitStyle = computed(() => ({
  width: box.w + 'px',
  height: box.h + 'px',
  transform: 'scale(' + box.k + ')',
  '--vrms-vh': box.h + 'px'
}))

/* ---------- collapsible sidebar ---------- */
const MINI_KEY = 'vrms_sb_mini'
function readMini () {
  try { return localStorage.getItem(MINI_KEY) === '1' } catch (e) { return false }
}
const mini = ref(readMini())
let autoCollapsed = false

function setMini (m, save) {
  mini.value = m
  if (save) {
    try { localStorage.setItem(MINI_KEY, m ? '1' : '0') } catch (e) { /* ignore */ }
  }
  setTimeout(() => window.dispatchEvent(new Event('resize')), 230)
}

/* For pages that collapse the menu themselves (the Heat Map does) and give it back afterwards.
   Usage in a page:  const nav = inject('vrmsNav');  nav.autoMini(true)  /  nav.autoMini(false) */
function autoMini (m) {
  if (m && !mini.value) autoCollapsed = true
  else if (!m && !autoCollapsed) return
  else if (!m) autoCollapsed = false
  setMini(m, false)
}
provide('vrmsNav', { mini, setMini, autoMini })

const navTitle = (label) => (mini.value || compact.value ? label : null)

/* ---------- Reports / Settings groups ---------- */
const groups = reactive({ reports: false, settings: false })

function syncGroups () {
  if (route.path.startsWith('/reports')) groups.reports = true
  if (route.path.startsWith('/audit-log') || route.path.startsWith('/users')) groups.settings = true
}

function onGroup (key) {
  if (mini.value) {
    // collapsed + group pressed: open the menu and show that submenu
    setMini(false, true)
    groups[key] = true
    return
  }
  groups[key] = !groups[key]
}

const isProgram = (p) => route.path === '/reports' && (route.query.program || route.query.prog || 'v') === p
const goReport = (p) => router.push({ path: '/reports', query: { program: p } })

/* ---------- signed-in user + logout ---------- */
const userName = computed(() => auth.user?.name || auth.user?.email || 'Signed in')
const userRole = computed(() => auth.user?.role_label || auth.user?.role || '')

const logoutOpen = ref(false)
const yesBtn = ref(null)

function openLogout () {
  logoutOpen.value = true
  nextTick(() => yesBtn.value && yesBtn.value.focus())
}

async function logout () {
  logoutOpen.value = false
  await auth.logout()
  router.push('/login')
}

function onKey (e) {
  if (e.key === 'Escape') logoutOpen.value = false
}

watch(() => route.fullPath, () => {
  syncGroups()
  fit()
})

// run once before the first paint so nothing flashes
fit()
syncGroups()

onMounted(() => {
  window.addEventListener('resize', fit)
  document.addEventListener('keydown', onKey)
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', fit)
  document.removeEventListener('keydown', onKey)
})
</script>

<style>
/* ===== fit-to-screen wrapper ===== */
.vrms-fit{--bg:#eef5f0;--vrms-bg:#edf1ee;--ink:#17261d;--vrms-ink:#1f2a24;--g:#136c3a;--mut:#66756c;--line:#e0e8e3;position:fixed;left:0;top:0;transform-origin:0 0;overflow:hidden;background:radial-gradient(1100px 460px at 88% -12%,#e0f1e6 0,transparent 62%),var(--bg,var(--vrms-bg));color:var(--ink,var(--vrms-ink));font:14px/1.5 Poppins,system-ui,sans-serif}
.vrms-shell{height:100%;min-height:0;overflow-x:hidden;overflow-y:auto;overscroll-behavior-y:contain}
.vrms-shell.shell-dashboard{overflow:hidden}
.vrms-row{display:flex;min-height:100%;height:max-content}
.vrms-row.dashboard-row{height:100%;min-height:0}

/* ===== sidebar ===== */
.sb{width:188px;flex:none;background:#136c3a;color:#fff;display:flex;flex-direction:column;padding:16px 14px;position:sticky;top:0;height:var(--vrms-vh,100vh);transition:width .2s ease;overflow:visible;z-index:1300}
.lg{display:flex;gap:10px;align-items:center;padding-bottom:14px;border-bottom:1px solid rgba(255,255,255,.18);margin-bottom:12px}
.lg svg{flex:none}
.lg b{display:block;font-size:10px;line-height:1.25;font-weight:700;letter-spacing:.01em}
.lg small{font-size:9.5px;opacity:.8}
.sb .lgi{width:42px;height:42px;border-radius:50%;flex:none;display:block;box-shadow:0 0 0 2px rgba(255,255,255,.85)}
.sb nav{display:grid;gap:4px;align-content:start;min-height:0;overflow-y:auto;scrollbar-width:none}
.sb nav::-webkit-scrollbar{display:none}
.sb a{display:flex;gap:10px;align-items:center;padding:10px 12px;border-radius:10px;color:#fff;text-decoration:none;font-weight:500;font-size:13px}
.sb a.on{background:rgba(255,255,255,.2);font-weight:600}
.sb a:hover{background:rgba(255,255,255,.12)}
.sb svg.i{width:16px;height:16px;flex:none;stroke:#fff;fill:none;stroke-width:1.7}
.chev{margin-left:auto;font-size:12px;opacity:.9;transition:transform .2s}
.sb nav a.grp.open .chev{transform:rotate(180deg)}
.sb nav .sub{display:none;background:rgba(0,0,0,.18);border-radius:10px;padding:6px 4px;margin:0;gap:2px}
.sb:not(.mini) nav .sub.open{display:grid}
.sb .sub a{display:flex;align-items:center;font-size:11px;gap:6px;padding:6px 8px;font-weight:600;white-space:nowrap}
.sb .sub a svg.i{width:13px;height:13px}
.sb nav .mapnav{display:contents}
.sb nav .mapnav button{display:flex;gap:10px;align-items:center;width:100%;padding:10px 12px;border:0;border-radius:10px;background:none;color:#fff;font:inherit;font-weight:500;font-size:13px;text-align:left;cursor:pointer}
.sb nav .mapnav button:hover{background:rgba(255,255,255,.12)}
.sb nav .mapnav button.on{background:rgba(255,255,255,.2);font-weight:600}
.sb nav .mapnav button svg.i{width:16px;height:16px;flex:none;stroke:#fff;fill:none;stroke-width:1.7}
.me{margin-top:auto;display:flex;gap:10px;align-items:center;font-size:12px;font-weight:600;padding:8px 0}
.me i{width:30px;height:30px;border-radius:50%;background:rgba(255,255,255,.3)}
.me small{display:block;font-weight:400;font-size:11px;opacity:.85}
.sb .lo{font-weight:700;font-size:12px;padding:8px 0}

/* collapse button */
.sb-tg{position:absolute;top:20px;right:8px;width:24px;height:24px;border:0;background:transparent;color:rgba(255,255,255,.75);box-shadow:none;border-radius:7px;font-size:18px;line-height:1;display:grid;place-items:center;padding:0 0 2px;z-index:20;transition:transform .2s}
.sb-tg:hover{background:rgba(255,255,255,.16);color:#fff}

/* collapsed (mini) */
.sb.mini{width:68px;padding:16px 10px}
.sb.mini .sb-tg{transform:rotate(180deg);top:62px;right:auto;left:50%;margin-left:-12px}
.sb.mini .lg{justify-content:center}
.sb.mini .lg>div{display:none}
.sb.mini nav a{font-size:0;justify-content:center;padding:11px 0;gap:0}
.sb.mini nav a svg.i{width:18px;height:18px}
.sb.mini nav .mapnav button{font-size:0;justify-content:center;padding:11px 0;gap:0}
.sb.mini nav .mapnav button svg.i{width:18px;height:18px}
.sb.mini .chev,.sb.mini .sub{display:none}
.sb.mini .me{justify-content:center}
.sb.mini .me>div{display:none}
.sb.mini .lo{font-size:0;justify-content:center}
.sb.mini .lo:before{content:"\21E5";font-size:18px}

/* ===== page area ===== */
.ct{flex:1;min-width:0;padding:22px 28px 40px}
.ct.ct-dashboard{box-sizing:border-box;height:100%;min-height:0;overflow:hidden;padding:32px 22px 12px 18px}
.ct.ct-incidents{box-sizing:border-box;min-height:var(--vrms-vh,100vh);padding:18px 24px 16px}
@media(max-width:1100px){.vrms-shell.shell-dashboard{overflow-y:auto}.vrms-row.dashboard-row{height:max-content;min-height:100%}.ct.ct-dashboard,.ct.ct-incidents{height:auto;min-height:100%;overflow:visible;padding:16px 18px 20px}}

/* ===== logout confirmation ===== */
.lgo{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;background:rgba(16,40,28,.45);padding:16px}
.lgo-card{background:#fff;width:min(440px,100%);padding:20px 8px 8px;border-radius:6px;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.25);font-family:Inter,system-ui,sans-serif}
.lgo-ic{width:28px;height:28px;margin:0 auto 8px;border-radius:50%;background:#e3f1e8;color:#136c3a;display:flex;align-items:center;justify-content:center;font-size:13px;box-sizing:content-box;padding:8px}
.lgo-card h3{margin:0 0 8px;font-size:12px;font-weight:600;color:#136c3a}
.lgo-card p{margin:0 0 14px;font-size:9px;color:#66756c}
.lgo-bt{display:flex;gap:8px;padding:0 6px 6px}
.lgo-bt button{flex:1;height:34px;border-radius:5px;font:600 10px Inter,system-ui,sans-serif;cursor:pointer;border:1px solid #d9e2dc;background:#fff;color:#17261d}
.lgo-bt button.ok{background:#0d7a3a;border-color:#0d7a3a;color:#fff}
.lgo-bt button:hover{filter:brightness(.96)}
.lgo-bt button:focus-visible{outline:2px solid #136c3a;outline-offset:2px}

@media print {
  html, body, #q-app, .vrms-fit, .vrms-shell, .vrms-row, .ct, .q-layout, .q-page-container, .q-page {
    position: static !important;
    width: auto !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
    transform: none !important;
    margin: 0 !important;
    padding: 0 !important;
    background: #fff !important;
    display: block !important;
  }
  .sb, .lgo {
    display: none !important;
  }
}
</style>