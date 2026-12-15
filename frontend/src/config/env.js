/**
 * Environment flags.
 * Quasar defines `.env` boolean literals (e.g. `true`) as actual booleans on
 * `import.meta.env`, while Vite/Vitest may expose strings (`'true'`).
 */
export const USE_MOCKS =
  import.meta.env.VITE_USE_MOCKS === true ||
  import.meta.env.VITE_USE_MOCKS === 'true'

export const API_URL =
  import.meta.env.VITE_API_URL || 'http://localhost:8000/api'
