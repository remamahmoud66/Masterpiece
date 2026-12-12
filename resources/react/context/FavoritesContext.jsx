import { createContext, useContext, useEffect, useState } from 'react';
import { api } from '../lib/api.js';

// The signed-in customer's favorites, as a set of "type:id" keys (e.g. "product:12"), shared by every heart on the page.
const FavoritesContext = createContext(null);

export function FavoritesProvider({ children }) {
  const [keys, setKeys] = useState(new Set());

  useEffect(() => {
    if (!window.SALLA.user) return;
    api('GET', '/api/favorites')
      .then((res) => setKeys(new Set(res.data.map((f) => f.type + ':' + f.item_id))))
      .catch(() => {});
  }, []);

  // POST /api/favorites switches one on or off; the answer says which
  async function toggle(type, id) {
    const res = await api('POST', '/api/favorites', { type, id });
    setKeys((old) => {
      const next = new Set(old);
      if (res.favorited) next.add(type + ':' + id);
      else next.delete(type + ':' + id);
      return next;
    });
    return res.favorited;
  }

  return (
    <FavoritesContext value={{ has: (type, id) => keys.has(type + ':' + id), toggle }}>{children}</FavoritesContext>
  );
}

export function useFavorites() {
  return useContext(FavoritesContext);
}
