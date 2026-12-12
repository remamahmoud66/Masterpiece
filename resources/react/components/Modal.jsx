import { useEffect, useId, useRef } from 'react';
import { createPortal } from 'react-dom';
import { t } from '../lib/api.js';

const FOCUSABLE =
  'a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select, textarea, [tabindex]:not([tabindex="-1"])';

/**
 * A real dialog: announced to screen readers, focus moves in, Tab stays inside, Escape closes,
 * and focus goes back to the button that opened it. size: '' | 'sm'.
 * labelledBy: the id of the dialog's heading, so it is announced by its title.
 */
export default function Modal({ onClose, size = '', children, labelledBy }) {
  const boxRef = useRef(null);
  const closeRef = useRef(onClose); // the latest onClose, for the key listener set up once
  useEffect(() => {
    closeRef.current = onClose;
  });
  const fallbackId = useId();

  useEffect(() => {
    const opener = document.activeElement;
    const box = boxRef.current;
    const focusables = () => [...box.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null);
    requestAnimationFrame(() => {
      const first = focusables().find((el) => !el.classList.contains('modal-close'));
      (first || box.querySelector('.modal-close'))?.focus({ preventScroll: true });
    });
    document.body.style.overflow = 'hidden';

    function onKey(e) {
      if (e.key === 'Escape') closeRef.current();
      if (e.key !== 'Tab') return;
      const list = focusables();
      if (!list.length) return;
      const first = list[0];
      const last = list[list.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
    document.addEventListener('keydown', onKey);
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = '';
      if (opener?.focus && document.contains(opener)) opener.focus({ preventScroll: true });
    };
  }, []);

  return createPortal(
    <div className="modal">
      <div className="modal-backdrop" onClick={onClose}></div>
      <div
        className={'modal-box ' + size}
        ref={boxRef}
        role="dialog"
        aria-modal="true"
        aria-labelledby={labelledBy || fallbackId}
      >
        <button type="button" className="icon-btn modal-close" onClick={onClose} aria-label={t('Close')}>
          <i className="bi bi-x-lg"></i>
        </button>
        {children}
      </div>
    </div>,
    document.body,
  );
}
