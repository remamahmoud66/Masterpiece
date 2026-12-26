import { createContext, useContext, useEffect, useRef, useState } from 'react';
import { api } from '../lib/api.js';

// The gift being built (kept in the Laravel session, so guests have one too).
// Any page can read it, and every change made through the API comes back here, so the whole page updates at once.
const CartContext = createContext(null);

export function CartProvider({ children }) {
  const [cart, setShown] = useState(null);
  const latest = useRef(null); // the gift as the server last answered, also between two draws of the page
  const last = useRef(Promise.resolve()); // the change being saved now: the next one waits for it

  function setCart(next) {
    latest.current = next;
    setShown(next);
  }

  useEffect(() => {
    api('GET', '/api/cart')
      .then(setCart)
      .catch(() => {});
  }, []);

  // change(): call the API, then keep the new gift it answers with. Changes run one at a time, in the order they
  // were clicked. The body can be a function of the gift at that moment (see addPieces).
  function change(method, url, body) {
    const run = last.current.then(async () => {
      const next = await api(method, url, typeof body === 'function' ? body(latest.current) : body);
      setCart(next);
      return next;
    });
    last.current = run.catch(() => {});
    return run;
  }

  // "+" and "−": counted from the gift itself, not from the number on the screen, so quick clicks are never lost
  function addPieces(id, step) {
    return change('PUT', '/api/cart/items/' + id, (gift) => ({
      quantity: Math.max(0, (gift?.items.find((i) => i.id === id)?.quantity ?? 0) + step),
    }));
  }

  return <CartContext value={{ cart, setCart, change, addPieces }}>{children}</CartContext>;
}

export function useCart() {
  return useContext(CartContext);
}
