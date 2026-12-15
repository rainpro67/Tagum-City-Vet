<template>
  <div class="login-page">
    <div class="login-shell">
      <!-- Left Photo Panel -->
      <div class="login-photo" :style="{ backgroundImage: `url(${officePhoto})` }">
        <div class="login-photo-overlay">
          <div class="login-photo-title">CITY VETERINARY OFFICE</div>
          <div class="login-photo-line"></div>
          <div class="login-photo-sub">TAGUM CITY · DAVAO DEL NORTE</div>
        </div>
      </div>

      <!-- Right Auth Pane -->
      <div class="login-pane">
        <div class="login-wrap">
          <div class="row items-center justify-center q-gutter-sm q-mb-lg">
            <img :src="sealImg" alt="City Veterinary Office seal" style="width: 50px; height: 50px; object-fit: contain" />
            <div>
              <div class="text-subtitle2 text-weight-bold text-primary" style="letter-spacing: 0.08em">CITY VETERINARY OFFICE</div>
              <div class="text-caption text-grey-7">Tagum City</div>
            </div>
          </div>

          <!-- Step 1: Credentials -->
          <div v-if="step === 1">
            <div class="text-h5 text-weight-bold text-dark">Log in</div>
            <div class="text-caption text-grey-7 q-mb-md">Enter your details to access your account.</div>

            <q-form @submit.prevent="handleLogin" class="q-gutter-y-sm">
              <div>
                <div class="text-caption text-weight-bold q-mb-xs">Email</div>
                <q-input
                  v-model="email"
                  type="email"
                  outlined
                  dense
                  placeholder="admin@yourcity.gov"
                  autocomplete="username"
                  :disable="loading"
                >
                  <template #prepend><q-icon name="person_outline" color="secondary" /></template>
                </q-input>
              </div>

              <div>
                <div class="text-caption text-weight-bold q-mb-xs">Password</div>
                <q-input
                  v-model="password"
                  :type="showPassword ? 'text' : 'password'"
                  outlined
                  dense
                  placeholder="Enter your password"
                  autocomplete="current-password"
                  :disable="loading"
                >
                  <template #prepend><q-icon name="lock_outline" color="secondary" /></template>
                  <template #append>
                    <q-btn
                      flat
                      round
                      dense
                      size="sm"
                      :icon="showPassword ? 'visibility_off' : 'visibility'"
                      @click="showPassword = !showPassword"
                    />
                  </template>
                </q-input>
              </div>

              <div v-if="error" class="text-caption text-negative">{{ error }}</div>

              <div class="row items-center justify-between q-pt-xs">
                <q-checkbox v-model="remember" dense label="Remember me" />
                <q-btn flat dense no-caps size="sm" color="secondary" label="Forgot password?" @click="showForgotNote" />
              </div>

              <q-btn
                type="submit"
                unelevated
                rounded
                color="secondary"
                no-caps
                class="full-width q-py-sm text-weight-bold q-mt-sm"
                :loading="loading"
                label="Log in"
                icon-right="arrow_forward"
              />
            </q-form>

            <div class="q-mt-md q-pa-sm rounded-borders text-caption" style="background: #f1f7f3; border: 1px dashed #b9d3c3; color: #2d4a39">
              Default seeded admin: <b>admin@yourcity.gov</b> / <b>Admin@12345</b>
            </div>
          </div>

          <!-- Step 2: 6-digit OTP Verification -->
          <div v-else-if="step === 2">
            <div class="text-h5 text-weight-bold text-dark">Verify your identity</div>
            <div class="text-caption text-grey-7 q-mb-md">
              Enter the 6-digit code sent to <b class="text-primary">{{ maskedEmail }}</b>.
              Expires in <b class="text-primary">{{ formattedExpiry }}</b>.
            </div>

            <q-form @submit.prevent="handleVerify" class="q-gutter-y-md">
              <div class="row q-col-gutter-xs">
                <div v-for="i in 6" :key="i" class="col-2">
                  <input
                    :ref="el => (otpRefs[i - 1] = el)"
                    v-model="otpDigits[i - 1]"
                    type="text"
                    inputmode="numeric"
                    maxlength="1"
                    class="otp-box"
                    @input="onOtpInput(i - 1)"
                    @keydown.backspace="onOtpBackspace(i - 1, $event)"
                    @paste.prevent="onOtpPaste"
                  />
                </div>
              </div>

              <div v-if="error" class="text-caption text-negative">{{ error }}</div>

              <div v-if="demoOtp" class="q-pa-sm rounded-borders text-caption" style="background: #f1f7f3; border: 1px dashed #b9d3c3; color: #2d4a39">
                Local dev OTP code: <b>{{ demoOtp }}</b>
              </div>

              <q-btn
                type="submit"
                unelevated
                rounded
                color="secondary"
                no-caps
                class="full-width q-py-sm text-weight-bold"
                :disable="otpCode.length !== 6 || expiresLeft <= 0"
                :loading="loading"
                label="Verify"
              />
            </q-form>

            <div class="row items-center justify-between q-mt-md text-caption text-grey-7">
              <span>Didn’t get the code?</span>
              <span v-if="resendWait > 0"><b>Resend in {{ resendWait }}s</b></span>
              <q-btn v-else flat dense no-caps size="sm" color="secondary" label="Resend code" @click="handleResend" />
            </div>

            <div class="text-center q-mt-md pt-sm" style="border-top: 1px solid #e6ece8">
              <q-btn flat dense no-caps color="secondary" label="Back to log in" @click="resetToStep1" />
            </div>
          </div>

          <!-- Step 3: Verified -->
          <div v-else class="text-center">
            <q-avatar size="50px" color="secondary" text-color="white" icon="check" class="q-mb-md" />
            <div class="text-h5 text-weight-bold text-dark">You’re verified</div>
            <div class="text-caption text-grey-7 q-mb-md">Your code was accepted. Taking you to your dashboard.</div>
            <q-linear-progress :value="redirectProgress" color="secondary" rounded size="6px" class="q-mb-xs" />
            <div class="text-caption text-grey-7 q-mb-md">Redirecting in {{ redirectLeft }}s</div>
            <q-btn
              unelevated
              rounded
              color="secondary"
              no-caps
              class="full-width q-py-sm text-weight-bold"
              label="Continue to dashboard"
              @click="enterDashboard"
            />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'
import officePhoto from '@/assets/office-photo.jpg'
import sealImg from '@/assets/cvo-seal.png'
import { authApi } from '@/services/vrmsService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const step = ref(1)
const email = ref('admin@yourcity.gov')
const password = ref('Admin@12345')
const remember = ref(false)
const showPassword = ref(false)
const loading = ref(false)
const error = ref('')
const demoOtp = ref('')

const otpDigits = ref(['', '', '', '', '', ''])
const otpRefs = ref([])
const expiresLeft = ref(300)
const resendWait = ref(30)
const redirectLeft = ref(3)
const redirectProgress = ref(0)

let timerId = null
let redirectTimerId = null

const otpCode = computed(() => otpDigits.value.join(''))
const maskedEmail = computed(() => {
  const [local = '', domain = ''] = email.value.split('@')
  return `${local.slice(0, 2)}••@${domain}`
})
const formattedExpiry = computed(() => {
  const mins = Math.floor(expiresLeft.value / 60)
  const secs = String(expiresLeft.value % 60).padStart(2, '0')
  return `${mins}:${secs}`
})

function clearTimers() {
  if (timerId) clearInterval(timerId)
  if (redirectTimerId) clearInterval(redirectTimerId)
}

function startOtpTimers() {
  clearTimers()
  expiresLeft.value = 300
  resendWait.value = 30
  timerId = setInterval(() => {
    if (expiresLeft.value > 0) expiresLeft.value--
    if (resendWait.value > 0) resendWait.value--
  }, 1000)
}

function showForgotNote() {
  ui.toast('Password resets are handled by your Head Admin in User Management.', 'warning')
}

async function handleLogin() {
  error.value = ''
  if (!email.value.trim() || !password.value) {
    error.value = 'Enter your email and password.'
    return
  }
  loading.value = true
  try {
    const res = await authApi.login({ email: email.value.trim(), password: password.value })
    demoOtp.value = res.demo_otp || ''
    otpDigits.value = ['', '', '', '', '', '']
    step.value = 2
    startOtpTimers()
    setTimeout(() => otpRefs.value[0]?.focus(), 60)
  } catch (err) {
    error.value = err.response?.data?.message || 'Unable to sign in. Please check your credentials.'
  } finally {
    loading.value = false
  }
}

function onOtpInput(idx) {
  otpDigits.value[idx] = otpDigits.value[idx].replace(/\D/g, '').slice(-1)
  if (otpDigits.value[idx] && idx < 5) {
    otpRefs.value[idx + 1]?.focus()
  }
}

function onOtpBackspace(idx, evt) {
  if (!otpDigits.value[idx] && idx > 0) {
    evt.preventDefault()
    otpDigits.value[idx - 1] = ''
    otpRefs.value[idx - 1]?.focus()
  }
}

function onOtpPaste(evt) {
  const text = (evt.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6)
  text.split('').forEach((ch, idx) => {
    otpDigits.value[idx] = ch
  })
  otpRefs.value[Math.min(text.length, 5)]?.focus()
}

async function handleResend() {
  error.value = ''
  const res = await authApi.resendOtp({ email: email.value.trim() })
  demoOtp.value = res.demo_otp || ''
  otpDigits.value = ['', '', '', '', '', '']
  startOtpTimers()
  otpRefs.value[0]?.focus()
}

async function handleVerify() {
  error.value = ''
  loading.value = true
  try {
    const res = await authApi.verifyOtp({ email: email.value.trim(), code: otpCode.value })
    auth.setSession(res.token, res.user, remember.value)
    clearTimers()
    step.value = 3
    redirectLeft.value = 3
    redirectProgress.value = 0.05
    redirectTimerId = setInterval(() => {
      redirectLeft.value--
      redirectProgress.value = (3 - Math.max(redirectLeft.value, 0)) / 3
      if (redirectLeft.value <= 0) {
        enterDashboard()
      }
    }, 1000)
  } catch (err) {
    error.value = err.response?.data?.message || 'That code isn’t right. Try again.'
    otpDigits.value = ['', '', '', '', '', '']
    otpRefs.value[0]?.focus()
  } finally {
    loading.value = false
  }
}

function enterDashboard() {
  clearTimers()
  router.push('/dashboard')
}

function resetToStep1() {
  clearTimers()
  error.value = ''
  demoOtp.value = ''
  step.value = 1
}

onBeforeUnmount(clearTimers)
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px;
  background: linear-gradient(#e2eae4 0, #eef4ef 150px) #eef4ef;
}
.login-shell {
  display: grid;
  grid-template-columns: 1fr 1fr;
  width: min(1000px, 100%);
  min-height: 620px;
  background: #fff;
  border-radius: 24px;
  overflow: hidden;
  box-shadow: 0 22px 50px rgba(15, 70, 40, 0.12), 0 2px 6px rgba(15, 70, 40, 0.06);
}
.login-photo {
  position: relative;
  background-color: #2b3a33;
  background-size: cover;
  background-position: center;
}
.login-photo::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(6, 28, 16, 0.65) 0, rgba(6, 28, 16, 0.05) 48%, rgba(6, 28, 16, 0.35) 100%);
}
.login-photo-overlay {
  position: relative;
  z-index: 1;
  padding: 28px 30px;
  color: #fff;
}
.login-photo-title {
  font-size: 18px;
  font-weight: 700;
  letter-spacing: 0.14em;
}
.login-photo-line {
  width: 44px;
  height: 2px;
  background: rgba(255, 255, 255, 0.85);
  margin: 8px 0;
}
.login-photo-sub {
  font-size: 11px;
  letter-spacing: 0.15em;
}
.login-pane {
  display: grid;
  place-items: center;
  padding: 36px 42px;
}
.login-wrap {
  width: min(370px, 100%);
}
.otp-box {
  width: 100%;
  height: 46px;
  border: 0;
  border-radius: 10px;
  background: #e5e8e6;
  text-align: center;
  font-size: 18px;
  font-weight: 700;
  outline: none;
}
.otp-box:focus {
  background: #fff;
  box-shadow: 0 0 0 2px #16883f;
}
@media (max-width: 820px) {
  .login-shell {
    grid-template-columns: 1fr;
  }
  .login-photo {
    min-height: 160px;
  }
  .login-pane {
    padding: 28px 22px;
  }
}
</style>
