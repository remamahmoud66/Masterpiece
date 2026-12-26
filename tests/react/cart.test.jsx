import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { CartProvider, useCart } from '../../resources/react/context/CartContext.jsx';

// a small server: it keeps one product's quantity, answers slowly, and refuses more than 4 pieces
let quantity;
const sent = [];

beforeEach(() => {
  quantity = 1;
  sent.length = 0;
  vi.stubGlobal('fetch', async (url, options) => {
    await new Promise((r) => setTimeout(r, 20));
    if (options.method === 'PUT') {
      const asked = JSON.parse(options.body).quantity;
      sent.push(asked);
      if (asked > 4) return new Response(JSON.stringify({ message: 'Full' }), { status: 422 });
      quantity = asked;
    }
    return new Response(JSON.stringify({ items: quantity ? [{ id: 7, quantity }] : [] }), { status: 200 });
  });
});
afterEach(() => vi.unstubAllGlobals());

function Stepper() {
  const { cart, addPieces } = useCart();
  return (
    <>
      <button onClick={() => addPieces(7, 1).catch(() => {})}>more</button>
      <button onClick={() => addPieces(7, -1).catch(() => {})}>less</button>
      <output>{cart ? (cart.items[0]?.quantity ?? 0) : ''}</output>
    </>
  );
}

const shown = () => screen.getByRole('status').textContent;

async function open() {
  render(<CartProvider><Stepper /></CartProvider>);
  await waitFor(() => expect(shown()).toBe('1'));
}

describe('The gift being built', () => {
  it('counts every quick click on +', async () => {
    await open();
    act(() => { for (let i = 0; i < 3; i++) fireEvent.click(screen.getByText('more')); });
    await waitFor(() => expect(shown()).toBe('4'));
    expect(sent).toEqual([2, 3, 4]);
  });

  it('goes on working after the server refuses one change', async () => {
    await open();
    act(() => {
      for (let i = 0; i < 4; i++) fireEvent.click(screen.getByText('more'));   // the last one does not fit
      fireEvent.click(screen.getByText('less'));
    });
    await waitFor(() => expect(sent).toEqual([2, 3, 4, 5, 3]));
    await waitFor(() => expect(shown()).toBe('3'));
  });

  it('never asks for less than nothing', async () => {
    await open();
    act(() => { for (let i = 0; i < 3; i++) fireEvent.click(screen.getByText('less')); });
    await waitFor(() => expect(sent).toEqual([0, 0, 0]));
    expect(shown()).toBe('0');
  });
});
