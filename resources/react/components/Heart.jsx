import { useState } from 'react';
import { useNavigate } from 'react-router';
import { t } from '../lib/api.js';
import { useFavorites } from '../context/FavoritesContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

// six little dots that fly out when something is saved
const BURST = Array.from({ length: 6 }, (_, i) => {
  const angle = ((Math.PI * 2) / 6) * i;
  return { '--x': Math.cos(angle) * 22 + 'px', '--y': Math.sin(angle) * 22 + 'px' };
});

// The heart on a basket, product or card: saves it to favorites (guests are asked to log in first).
export default function Heart({ type, id, name }) {
  const favorites = useFavorites();
  const toast = useToast();
  const navigate = useNavigate();
  const [popping, setPopping] = useState(false); // the pop and the burst, only when something is saved
  const on = favorites.has(type, id);

  async function click(e) {
    e.preventDefault();
    e.stopPropagation();
    if (!window.SALLA.user) {
      toast(t('Log in to save your favorites.'), 'error');
      setTimeout(() => navigate('/login'), 900);
      return;
    }
    try {
      const saved = await favorites.toggle(type, id);
      setPopping(saved);
      toast(saved ? t('Saved to favorites') : t('Removed from favorites'));
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <button
      type="button"
      className={'heart' + (on ? ' on' : '') + (popping ? ' pop' : '')}
      onClick={click}
      aria-label={t('Add to favorites') + (name ? ' — ' + name : '')}
      aria-pressed={on}
    >
      <i className={'bi ' + (on ? 'bi-heart-fill' : 'bi-heart')}></i>
      {popping && (
        <span className="burst" onAnimationEnd={() => setPopping(false)}>
          {BURST.map((style, i) => (
            <i key={i} style={style}></i>
          ))}
        </span>
      )}
    </button>
  );
}
