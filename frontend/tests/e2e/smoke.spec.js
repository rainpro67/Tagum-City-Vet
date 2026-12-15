import { expect, test } from '@playwright/test'

test('Super Admin login -> OTP -> Event verification and management flow', async ({
  page
}) => {
  await page.goto('/#/login')
  await expect(page.getByRole('heading', { name: 'Log in' })).toBeVisible()

  await page.getByRole('button', { name: 'Head admin' }).click()
  await page.getByRole('button', { name: 'Log in' }).click()

  await expect(page.getByText('Verify your identity')).toBeVisible()

  const code = '482916'
  for (let i = 0; i < 6; i++) {
    await page.getByLabel(`Digit ${i + 1}`).fill(code[i])
  }
  await page.getByRole('button', { name: 'Verify & Continue' }).click()

  await expect(page).toHaveURL(/dashboard/)
  await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible()
  await expect(page.getByText('Animals Statistics')).toBeVisible()

  await page.goto('/#/stocks')
  await expect(page.getByRole('heading', { name: 'Stocks' })).toBeVisible()
  await expect(page.getByText('Anti-rabies vaccine').first()).toBeVisible()

  await page.goto('/#/events')
  await expect(
    page.getByRole('heading', { name: 'Events', exact: true })
  ).toBeVisible()
  await expect(page.getByText('Free Anti-Rabies Vaccination Day')).toBeVisible()

  await page.getByRole('button', { name: 'Check Client ID' }).click()
  await expect(
    page.getByRole('heading', { name: 'Verify Client ID' })
  ).toBeVisible()
  await expect(
    page.getByRole('heading', { name: 'Enter Client ID' })
  ).toBeVisible()
  await page.getByLabel('Client or pet ID').fill('CL-2026-0001')
  await page.getByRole('button', { name: 'Verify' }).click()
  await expect(page.getByText('Free Anti-Rabies Vaccination Day')).toBeVisible()
  await page
    .getByRole('listitem')
    .filter({ hasText: 'Free Anti-Rabies Vaccination Day' })
    .getByRole('button', { name: 'Open' })
    .click()
  await expect(
    page.getByRole('button', { name: 'Back to event' })
  ).toBeVisible()
  await page.getByRole('button', { name: 'Back to event' }).click()

  await expect(
    page.getByRole('heading', { name: 'Registered Persons' })
  ).toBeVisible()
  await page
    .getByRole('row')
    .filter({ hasText: 'Juan Dela Cruz' })
    .getByRole('button', { name: 'Review' })
    .click()
  await expect(
    page.getByRole('heading', { name: 'Juan Dela Cruz' })
  ).toBeVisible()
  await expect(page.getByText('Waiting for your decision')).toBeVisible()
  await page.getByRole('button', { name: /Bantay/ }).click()
  await expect(page.getByText('Birthday')).toBeVisible()
  await expect(page.getByText('Vaccine records')).toBeVisible()
  await page
    .locator('.animal-review-footer')
    .getByRole('button', { name: 'Approve' })
    .click()
  await expect(page.getByText('Approve animal?')).toBeVisible()
  await expect(page.getByText('RB-2026-0801')).toBeVisible()
  await page.getByRole('button', { name: 'Yes, approve' }).click()

  await page.getByRole('button', { name: /Bantay/ }).click()
  await page
    .locator('.animal-review-footer')
    .getByRole('button', { name: 'Mark as completed' })
    .click()
  await expect(page.getByText('Completed', { exact: true })).toBeVisible()
  await expect(page.getByText(/added to the Vaccination Report/)).toBeVisible()
  await page.getByRole('button', { name: 'OK' }).click()
  await page.getByRole('button', { name: 'Back to event' }).click()

  await page.getByRole('button', { name: 'End event' }).click()
  await expect(page.getByText('End this event?')).toBeVisible()
  await page.getByRole('button', { name: 'No, go back' }).click()

  await page.getByRole('button', { name: 'Back to Events' }).click()
  await page.getByRole('button', { name: 'New Event' }).click()
  await expect(page.getByRole('button', { name: 'Save event' })).toBeVisible()
  const formLabels = (
    await page.locator('#event-form .q-field__label').allTextContents()
  ).map(label => label.trim())
  expect(formLabels).toEqual([
    'Event name *',
    'Event type *',
    'Date *',
    'Location *',
    'Start time *',
    'End time *',
    'Max registrants *',
    'Veterinarian *',
    'Medicine to use *',
    'Medicine lot no. *'
  ])
})
