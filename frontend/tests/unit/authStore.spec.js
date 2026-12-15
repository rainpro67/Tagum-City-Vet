import {
  afterAll,
  afterEach,
  beforeAll,
  beforeEach,
  describe,
  expect,
  it
} from 'vitest'
import { setupServer } from 'msw/node'
import { createPinia, setActivePinia } from 'pinia'
import { handlers } from '@/mocks/handlers'
import { resetMockDb } from '@/mocks/seed'
import { useAuthStore } from '@/stores/authStore'

const server = setupServer(...handlers)

describe('authStore + MSW 2FA OTP flow', () => {
  beforeAll(() => server.listen({ onUnhandledRequest: 'error' }))
  afterEach(() => {
    server.resetHandlers()
    resetMockDb()
  })
  afterAll(() => server.close())

  beforeEach(() => {
    localStorage.clear()
    setActivePinia(createPinia())
  })

  it('authenticates head_admin via login + 6-digit OTP and logs out cleanly', async () => {
    const authStore = useAuthStore()

    const step1 = await authStore.loginStepOne({
      email: 'admin@tagumvet.gov.ph',
      password: 'Admin@12345',
      remember: false
    })
    expect(step1.expiresInSeconds).toBe(300)
    expect(step1.demoCode).toBe('482916')
    expect(authStore.isAuthenticated).toBe(false)

    await authStore.verifyOtp(step1.demoCode)
    expect(authStore.isAuthenticated).toBe(true)
    expect(authStore.can('users.manage')).toBe(true)
    expect(authStore.canPortal('super-admin')).toBe(true)

    await authStore.logout('manual')
    expect(authStore.isAuthenticated).toBe(false)
    expect(authStore.user).toBeNull()
  })
})
