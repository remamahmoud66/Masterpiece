import { createContext, useContext, useEffect, useState } from 'react';
import { api } from '../lib/api.js';

// The gift being built (kept in the Laravel session, so guests have one too).
// Any page can read it, and every change made through the API comes back here, so the whole page updates at once.
const CartContext = createContext(null);

export function CartProvider({ children }) {
  const [cart, setCart] = useState(null);

  useEffect(() => {
    api('GET', '/api/cart')
      .then(setCart)
      .catch(() => {});
  }, []);

  // change(): call the API, then keep the new gift it answers with
  async function change(method, url, body) {
    const next = await api(method, url, body);
    setCart(next);
    return next;
  }

  return <CartContext value={{ cart, setCart, change }}>{children}</CartContext>;
}

export function useCart() {
  return useContext(CartContext);
}
