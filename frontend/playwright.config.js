import { defineConfig } from '@playwright/test'

export default defineConfig({
  testDir: './tests/e2e',
  timeout: 45000,
  use: {
    baseURL: 'http://127.0.0.1:4173',
    headless: true,
    ...(process.env.CI ? {} : { channel: 'msedge' })
  },
  webServer: {
    command: 'node tests/e2e/serve-spa.mjs',
    url: 'http://127.0.0.1:4173',
    timeout: 30000,
    reuseExistingServer: true
  }
})
