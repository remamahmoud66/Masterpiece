import { useState } from 'react';
import { useNavigate } from 'react-router';
import { api, t } from './api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

/**
 * "Order it again": the server puts the same basket and pieces back in the cart (what is still on sale today),
 * then the customer lands on the step to review them: the products for a basket they built, the card for a
 * ready-made gift. A cart already in progress is replaced, so we ask first.
 */
export default function useReorder() {
  const navigate = useNavigate();
  const { cart, setCart } = useCart() || {};
  const toast = useToast();
  const [busy, setBusy] = useState(null);

  async function reorder(reference) {
    const building = cart && (cart.count > 0 || cart.ready_made);
    if (building && !confirm(t('This replaces the gift you are building now. Continue?'))) return;
    setBusy(reference);
    try {
      const res = await api('POST', '/api/orders/' + encodeURIComponent(reference) + '/reorder');
      setCart?.(res.cart);
      if (res.skipped.length)
        toast(
          t('Back in your basket. Not available now: :items', {
            items: res.skipped.join(document.documentElement.lang === 'ar' ? '، ' : ', '),
          }),
          'error',
        );
      else toast(t('The same gift is back in your basket. Check it, then continue.'));
      navigate(res.next);
    } catch (err) {
      toast.error(err);
    } finally {
      setBusy(null);
    }
  }

  return { reorder, busy };
}
