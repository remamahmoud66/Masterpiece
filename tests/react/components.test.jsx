import { useState } from 'react';
import { describe, expect, it } from 'vitest';
import { fireEvent, render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router';
import Money from '../../resources/react/components/Money.jsx';
import Steps from '../../resources/react/components/Steps.jsx';
import { CodeBoxes } from '../../resources/react/pages/auth/parts.jsx';

describe('Money', () => {
  it('shows the price with the currency', () => {
    const { container } = render(<Money value={12.5} />);
    expect(container.textContent).toBe('12.50 JOD');
  });
});

describe('Steps', () => {
  it('marks the current step and links back to the done ones', () => {
    render(<MemoryRouter><Steps current={3} /></MemoryRouter>);

    expect(screen.getByRole('navigation', { name: 'Gift steps' })).toBeTruthy();
    expect(screen.getByText('Card').closest('[aria-current="step"]')).toBeTruthy();
    expect(screen.getByRole('link', { name: /Basket/ }).getAttribute('href')).toBe('/baskets');
    expect(screen.getByRole('link', { name: /Products/ }).getAttribute('href')).toBe('/products');
    expect(screen.queryByRole('link', { name: /Delivery/ })).toBeNull();   // not reached yet
  });
});

// the 6 boxes of the e-mail code and of two-step sign-in
function Boxes() {
  const [digits, setDigits] = useState(['', '', '', '', '', '']);
  return <><CodeBoxes digits={digits} setDigits={setDigits} /><output>{digits.join('')}</output></>;
}

describe('CodeBoxes', () => {
  it('spreads a pasted code over the boxes, keeping only digits', () => {
    const { container } = render(<Boxes />);
    fireEvent.paste(container.querySelector('.otp input'), { clipboardData: { getData: () => '12 34-56' } });
    expect(container.querySelector('output').textContent).toBe('123456');
  });

  it('moves on as the digits are typed', () => {
    const { container } = render(<Boxes />);
    const boxes = container.querySelectorAll('.otp input');
    fireEvent.change(boxes[0], { target: { value: '7' } });
    fireEvent.change(boxes[1], { target: { value: '8' } });
    expect(container.querySelector('output').textContent).toBe('78');
    expect(document.activeElement).toBe(boxes[2]);
  });
});
