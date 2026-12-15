<template>
  <div class="vrms-auth-wrap">
    <div class="vrms-auth-card vrms-card">
      <div
        class="vrms-auth-photo"
        role="img"
        aria-label="City Veterinary Office and City Agriculture Office building, Tagum City"
        :style="{ backgroundImage: `url(${loginPhoto})` }"
      >
        <div class="vrms-photo-caption">
          <strong>CITY VETERINARY OFFICE</strong>
          <span class="vrms-photo-rule" />
          <small>TAGUM CITY · DAVAO DEL NORTE</small>
        </div>
      </div>

      <main class="vrms-auth-pane">
        <div class="vrms-auth-content">
          <div class="vrms-auth-brand">
            <img
              class="vrms-auth-logo"
              :src="loginLogo"
              alt="City Veterinary Office seal"
            />
            <div class="vrms-auth-brand-copy">
              <strong>CITY VETERINARY OFFICE</strong>
              <span>Tagum City</span>
            </div>
          </div>

          <q-banner
            v-if="sessionExpiredBanner"
            dense
            rounded
            class="bg-amber-1 text-amber-10 q-mb-md"
          >
            <template #avatar>
              <q-icon name="schedule" color="warning" />
            </template>
            {{ $t('auth.sessionExpired') }}
          </q-banner>

          <q-banner
            v-if="errorMessage"
            dense
            rounded
            class="bg-red-1 text-red-10 q-mb-md"
          >
            <template #avatar>
              <q-icon name="error_outline" color="negative" />
            </template>
            {{ errorMessage }}
          </q-banner>

          <q-form
            v-if="step === 'login'"
            class="vrms-auth-form"
            @submit.prevent="onLoginSubmit"
          >
            <div class="vrms-auth-intro">
              <h1>{{ $t('auth.signInTitle') }}</h1>
              <p>{{ $t('auth.signInHint') }}</p>
            </div>

            <div class="vrms-auth-field-group">
              <label for="login-email">{{ $t('auth.emailLabel') }}</label>
              <q-input
                id="login-email"
                v-model="email"
                filled
                hide-bottom-space
                class="vrms-auth-field"
                type="email"
                autocomplete="email"
                aria-label="Email address"
                :placeholder="$t('auth.emailPlaceholder')"
                :rules="[v => !!v || 'Email is required']"
              >
                <template #prepend>
                  <q-icon name="mail_outline" color="primary" />
                </template>
              </q-input>
            </div>

            <div class="vrms-auth-field-group">
              <label for="login-password">{{ $t('auth.passwordLabel') }}</label>
              <q-input
                id="login-password"
                v-model="password"
                filled
                hide-bottom-space
                class="vrms-auth-field"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                aria-label="Password"
                :placeholder="$t('auth.passwordPlaceholder')"
                :rules="[v => !!v || 'Password is required']"
              >
                <template #prepend>
                  <q-icon name="lock_outline" color="primary" />
                </template>
                <template #append>
                  <q-btn
                    flat
                    round
                    dense
                    :icon="showPassword ? 'visibility_off' : 'visibility'"
                    :aria-label="
                      showPassword ? 'Hide password' : 'Show password'
                    "
                    @click="showPassword = !showPassword"
                  />
                </template>
              </q-input>
            </div>

            <div class="vrms-auth-options">
              <q-checkbox
                v-model="remember"
                dense
                :label="$t('auth.rememberMe')"
              />
              <q-btn
                flat
                dense
                no-caps
                color="primary"
                :label="$t('auth.forgotPassword')"
                @click="forgotOpen = true"
              />
            </div>

            <q-btn
              type="submit"
              unelevated
              no-caps
              class="vrms-auth-submit full-width"
              :loading="loading"
            >
              {{ $t('auth.signInButton') }}
              <q-icon name="arrow_forward" size="18px" />
            </q-btn>

            <div v-if="isMockMode" class="vrms-demo-box">
              <div class="vrms-demo-heading">
                <span>{{ $t('auth.demoTitle') }}</span>
                <q-badge color="positive" outline label="Mock Mode" />
              </div>
              <div class="vrms-demo-hint">{{ $t('auth.demoHint') }}</div>
              <div class="row q-gutter-xs">
                <q-btn
                  v-for="acct in demoAccounts"
                  :key="acct.id"
                  outline
                  dense
                  no-caps
                  size="xs"
                  color="primary"
                  :label="roleLabelOf(acct.role)"
                  @click="fillDemoAccount(acct)"
                />
              </div>
            </div>

            <div class="vrms-auth-register">
              Don't have an account? <span>Register</span>
            </div>
          </q-form>

          <q-form
            v-else-if="step === 'otp'"
            class="vrms-auth-form"
            @submit.prevent="onVerifyOtp"
          >
            <div class="vrms-auth-intro">
              <h1>Verify your identity</h1>
              <p>{{ $t('auth.otpSentTo', { email: maskedEmail }) }}</p>
            </div>

            <q-banner
              v-if="isMockMode && demoOtpCode"
              dense
              rounded
              class="bg-green-1 text-green-10"
            >
              <template #avatar>
                <q-icon name="key" color="primary" />
              </template>
              Demo verification code: <strong>{{ demoOtpCode }}</strong>
            </q-banner>

            <div class="vrms-otp-row" @paste.prevent="onOtpPaste">
              <input
                v-for="(_, idx) in 6"
                :key="idx"
                :ref="el => setOtpRef(el, idx)"
                v-model="otpDigits[idx]"
                type="text"
                inputmode="numeric"
                maxlength="1"
                class="vrms-otp-box"
                :aria-label="`Digit ${idx + 1}`"
                @input="onOtpInput(idx, $event)"
                @keydown.backspace="onOtpBackspace(idx, $event)"
              />
            </div>

            <div class="vrms-otp-resend">
              <span>
                {{
                  otpRemaining > 0
                    ? $t('auth.otpExpiresIn', {
                        time: formatCountdown(otpRemaining)
                      })
                    : $t('auth.otpExpired')
                }}
              </span>
              <q-btn
                flat
                dense
                no-caps
                color="primary"
                :disable="resendCooldown > 0 || loading"
                :label="
                  resendCooldown > 0
                    ? $t('auth.resendIn', { seconds: resendCooldown })
                    : $t('auth.resendCode')
                "
                @click="onResendOtp"
              />
            </div>

            <q-btn
              type="submit"
              unelevated
              no-caps
              class="vrms-auth-submit full-width"
              :loading="loading"
              :disable="otpCode.length !== 6 || otpRemaining <= 0"
              :label="$t('auth.verifyButton')"
            />

            <q-btn
              flat
              no-caps
              color="grey-7"
              class="full-width"
              :label="$t('auth.backToSignIn')"
              @click="onCancelOtp"
            />
          </q-form>

          <div v-else class="vrms-auth-verified">
            <q-icon name="check_circle" size="46px" color="positive" />
            <h1>{{ $t('auth.verifiedTitle') }}</h1>
            <p>{{ $t('auth.verifiedHint') }}</p>
          </div>
        </div>
      </main>
    </div>

    <AppModal
      v-model="forgotOpen"
      :title="$t('auth.forgotPasswordTitle')"
      max-width="420px"
    >
      <p class="text-body2 q-ma-none">{{ $t('auth.forgotPasswordBody') }}</p>
      <template #actions>
        <q-btn
          color="primary"
          unelevated
          no-caps
          :label="$t('common.ok')"
          @click="forgotOpen = false"
        />
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { z } from 'zod'
import loginPhoto from '@/assets/login-photo.jpg'
import loginLogo from '@/assets/logo-login.png'
import AppModal from '@/components/shared/AppModal.vue'
import { ROLE_DEFINITIONS } from '@/auth/permissions'
import { USE_MOCKS } from '@/config/env'
import { DEMO_ACCOUNTS } from '@/mocks/seed/demoAccounts'
import { useAuthStore } from '@/stores/authStore'
import { maskEmail } from '@/utils/formatters'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const isMockMode = USE_MOCKS
const demoAccounts = isMockMode ? DEMO_ACCOUNTS : []

const email = ref('')
const password = ref('')
const remember = ref(false)
const showPassword = ref(false)
const loading = ref(false)
const errorMessage = ref('')
const step = ref('login')
const forgotOpen = ref(false)

const otpDigits = ref(['', '', '', '', '', ''])
const otpInputs = ref([])
const otpRemaining = ref(300)
const resendCooldown = ref(30)
let timerHandle = null

const loginSchema = z.object({
  email: z.string().trim().email('Please enter a valid email address.'),
  password: z.string().min(1, 'Please enter your password.')
})

const sessionExpiredBanner = computed(() => route.query.expired === '1')
const maskedEmail = computed(() =>
  maskEmail(authStore.pendingOtp?.email || email.value)
)
const demoOtpCode = computed(() => authStore.pendingOtp?.demoCode || '')
const otpCode = computed(() => otpDigits.value.join(''))

function roleLabelOf(role) {
  return ROLE_DEFINITIONS[role]?.label || role
}

function fillDemoAccount(acct) {
  email.value = acct.email
  password.value = acct.password
  errorMessage.value = ''
}

function setOtpRef(el, idx) {
  if (el) otpInputs.value[idx] = el
}

function startTimers() {
  stopTimers()
  otpRemaining.value = Math.max(
    0,
    Math.round(
      ((authStore.pendingOtp?.expiresAt || Date.now() + 300000) - Date.now()) /
        1000
    )
  )
  resendCooldown.value = 30
  timerHandle = setInterval(() => {
    if (otpRemaining.value > 0) otpRemaining.value -= 1
    if (resendCooldown.value > 0) resendCooldown.value -= 1
  }, 1000)
}

function stopTimers() {
  if (timerHandle) {
    clearInterval(timerHandle)
    timerHandle = null
  }
}

function formatCountdown(secs) {
  const m = Math.floor(secs / 60)
  const s = secs % 60
  return `${m}:${String(s).padStart(2, '0')}`
}

async function onLoginSubmit() {
  errorMessage.value = ''
  const parsed = loginSchema.safeParse({
    email: email.value,
    password: password.value
  })
  if (!parsed.success) {
    errorMessage.value = parsed.error.issues[0]?.message || 'Invalid input.'
    return
  }

  loading.value = true
  try {
    await authStore.loginStepOne({
      email: parsed.data.email,
      password: parsed.data.password,
      remember: remember.value
    })
    otpDigits.value = ['', '', '', '', '', '']
    step.value = 'otp'
    startTimers()
    setTimeout(() => otpInputs.value[0]?.focus(), 50)
  } catch (err) {
    errorMessage.value =
      err?.response?.data?.message || err?.message || 'Unable to sign in.'
  } finally {
    loading.value = false
  }
}

function onOtpInput(idx, evt) {
  const val = String(evt.target.value || '')
    .replace(/\D/g, '')
    .slice(-1)
  otpDigits.value[idx] = val
  if (val && idx < 5) {
    otpInputs.value[idx + 1]?.focus()
  }
}

function onOtpBackspace(idx, evt) {
  if (!otpDigits.value[idx] && idx > 0) {
    evt.preventDefault()
    otpDigits.value[idx - 1] = ''
    otpInputs.value[idx - 1]?.focus()
  }
}

function onOtpPaste(evt) {
  const text = (evt.clipboardData?.getData('text') || '')
    .replace(/\D/g, '')
    .slice(0, 6)
  if (!text) return
  for (let i = 0; i < 6; i++) {
    otpDigits.value[i] = text[i] || ''
  }
  otpInputs.value[Math.min(text.length, 5)]?.focus()
}

async function onVerifyOtp() {
  errorMessage.value = ''
  loading.value = true
  try {
    await authStore.verifyOtp(otpCode.value)
    stopTimers()
    step.value = 'verified'
    const target =
      typeof route.query.redirect === 'string' &&
      route.query.redirect.startsWith('/')
        ? route.query.redirect
        : '/dashboard'
    setTimeout(() => router.replace(target), 600)
  } catch (err) {
    errorMessage.value =
      err?.response?.data?.message || err?.message || 'Verification failed.'
  } finally {
    loading.value = false
  }
}

async function onResendOtp() {
  errorMessage.value = ''
  loading.value = true
  try {
    await authStore.resendOtp()
    otpDigits.value = ['', '', '', '', '', '']
    startTimers()
  } catch (err) {
    errorMessage.value =
      err?.response?.data?.message || 'Could not resend code.'
  } finally {
    loading.value = false
  }
}

function onCancelOtp() {
  stopTimers()
  authStore.cancelOtp()
  step.value = 'login'
  errorMessage.value = ''
}

onMounted(() => {
  if (authStore.isAuthenticated) {
    router.replace('/dashboard')
  }
})

onBeforeUnmount(() => {
  stopTimers()
})
</script>

<style scoped lang="scss">
.vrms-auth-wrap {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 32px 24px;
  background: linear-gradient(#e2eae4 0, #eef4ef 150px) #eef4ef;
  font-family: 'Poppins', Inter, system-ui, sans-serif;
}

.vrms-auth-card {
  display: grid;
  grid-template-columns: 1fr 1fr;
  width: 100%;
  max-width: 1000px;
  min-height: min(640px, calc(100vh - 64px));
  padding: 0;
  border: 0;
  border-radius: 24px;
  overflow: hidden;
  background: #fff;
  box-shadow:
    0 22px 50px rgba(15, 70, 40, 0.12),
    0 2px 6px rgba(15, 70, 40, 0.06);
}

.vrms-auth-photo {
  position: relative;
  background-color: #2b3a33;
  background-position: 4% 72%;
  background-size: auto 125%;
  background-repeat: no-repeat;

  &::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(
      180deg,
      rgba(6, 28, 16, 0.62) 0,
      rgba(6, 28, 16, 0) 46%,
      rgba(6, 28, 16, 0.28) 100%
    );
  }
}

.vrms-photo-caption {
  position: absolute;
  z-index: 1;
  top: 28px;
  left: 30px;
  color: #fff;
  text-shadow: 0 1px 10px rgba(0, 0, 0, 0.35);

  strong {
    display: block;
    font-size: 19px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: 0.14em;
  }

  small {
    display: block;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 0.16em;
  }
}

.vrms-photo-rule {
  display: block;
  width: 44px;
  height: 2px;
  margin: 9px 0 8px;
  border-radius: 2px;
  background: #fff;
  opacity: 0.85;
}

.vrms-auth-pane {
  display: grid;
  place-items: center;
  padding: 36px 44px;
}

.vrms-auth-content {
  width: min(380px, 100%);
}

.vrms-auth-brand {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-bottom: 26px;
}

.vrms-auth-logo {
  display: block;
  width: 52px;
  height: 52px;
  flex: none;
}

.vrms-auth-brand-copy {
  strong,
  span {
    display: block;
  }

  strong {
    color: #0d6b35;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: 0.1em;
  }

  span {
    margin-top: 2px;
    color: #5b6b62;
    font-size: 11.5px;
  }
}

.vrms-auth-form {
  display: grid;
  gap: 16px;
  margin-top: 22px;
}

.vrms-auth-intro {
  h1 {
    margin: 0;
    color: #10281c;
    font-size: 28px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.01em;
  }

  p {
    margin: 6px 0 0;
    color: #5b6b62;
    font-size: 13px;
    line-height: 1.5;
  }
}

.vrms-auth-field-group {
  label {
    display: block;
    margin: 0 0 7px;
    font-size: 13px;
    font-weight: 600;
  }
}

.vrms-auth-field {
  :deep(.q-field__control) {
    height: 44px;
    border-radius: 10px;
    background: #dadada !important;
    color: #10281c;
  }

  :deep(.q-field__control::before),
  :deep(.q-field__control::after) {
    border: 0 !important;
  }

  :deep(.q-field__prepend) {
    padding-right: 12px;
    color: #16883f;
  }

  :deep(.q-field__append) {
    height: 44px;
  }

  :deep(.q-field__native),
  :deep(.q-field__input) {
    min-height: 44px;
    padding-top: 0;
    padding-bottom: 0;
    color: #10281c;
    font-family: inherit;
    font-size: 14px;
  }

  :deep(.q-field__native::placeholder),
  :deep(.q-field__input::placeholder) {
    color: #8b8b8b;
    opacity: 1;
  }
}

.vrms-auth-options {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: -2px 0 0;
  font-size: 12.5px;

  :deep(.q-checkbox__label) {
    font-size: 12.5px;
  }

  :deep(.q-btn) {
    font-size: 12.5px;
    font-weight: 600;
  }
}

.vrms-auth-submit {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 46px;
  border-radius: 999px;
  background: #16883f !important;
  color: #fff !important;
  font-family: inherit;
  font-size: 15px;
  font-weight: 600;
  text-transform: none;

  &:hover {
    background: #0d6b35 !important;
  }
}

.vrms-demo-box {
  padding: 8px 10px;
  border: 1px dashed #b9d3c3;
  border-radius: 10px;
  background: #f1f7f3;
  color: #2d4a39;
  font-size: 11px;
}

.vrms-demo-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 4px;
  color: #0d6b35;
  font-weight: 600;
}

.vrms-demo-hint {
  margin-bottom: 6px;
  color: #5b6b62;
  line-height: 1.4;
}

.vrms-auth-register {
  margin-top: 2px;
  color: #5b6b62;
  font-size: 13px;
  text-align: center;

  span {
    color: #16883f;
    font-weight: 600;
  }
}

.vrms-otp-row {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 8px;
  margin-top: 22px;
}

.vrms-otp-box {
  width: 100%;
  height: 46px;
  padding: 0;
  border: 0;
  border-radius: 10px;
  background: #dadada;
  color: #10281c;
  text-align: center;
  font: inherit;
  font-size: 18px;
  font-weight: 600;
  transition:
    background 0.15s,
    box-shadow 0.15s;

  &:focus {
    outline: none;
    background: #fff;
    box-shadow: 0 0 0 2px #16883f;
  }
}

.vrms-otp-resend {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 14px;
  color: #5b6b62;
  font-size: 12px;
}

.vrms-auth-verified {
  text-align: center;

  h1 {
    margin: 8px 0;
    color: #10281c;
    font-size: 24px;
  }

  p {
    margin: 0;
    color: #5b6b62;
    font-size: 13px;
  }
}

@media (max-width: 820px) {
  .vrms-auth-wrap {
    padding: 16px;
  }

  .vrms-auth-card {
    grid-template-columns: 1fr;
    min-height: 0;
  }

  .vrms-auth-photo {
    min-height: 150px;
    background-size: cover;
    background-position: 20% 62%;
  }

  .vrms-photo-caption {
    top: 20px;
    left: 22px;

    strong {
      font-size: 16px;
    }
  }

  .vrms-auth-pane {
    padding: 28px 22px;
  }
}
</style>
