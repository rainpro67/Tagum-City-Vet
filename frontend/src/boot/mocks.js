import { defineBoot } from '#q-app'
import { USE_MOCKS } from '@/config/env'

export default defineBoot(async () => {
  if (!USE_MOCKS) {
    return
  }

  const { worker } = await import('@/mocks/browser')
  await worker.start({
    onUnhandledRequest: 'bypass',
    serviceWorker: {
      url: '/mockServiceWorker.js'
    }
  })
})
