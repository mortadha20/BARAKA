import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { StatusBadge } from '../components/Ui'

describe('StatusBadge', () => {
  it('formats machine statuses for humans', () => {
    render(<StatusBadge status="cash_on_pickup" />)
    expect(screen.getByText('CASH ON PICKUP')).toBeTruthy()
  })
})
