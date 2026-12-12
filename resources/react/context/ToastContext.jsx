import { createContext, useContext, useState } from 'react';
import { errorMessage } from '../lib/api.js';

// Small messages at the bottom of the screen ("Saved to favorites"), shared by every page.
const ToastContext = createContext(null);

export function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([]);

  function toast(message, type = 'success') {
    const id = Date.now() + Math.random();
    setToasts((list) => [...list, { id, message, type }]);
    setTimeout(() => setToasts((list) => list.map((x) => (x.id === id ? { ...x, leaving: true } : x))), 3600);
    setTimeout(() => setToasts((list) => list.filter((x) => x.id !== id)), 3900);
  }

  // toast.error(err): the first message of an API error, in red (the pages call this after every failed request)
  toast.error = (error) => toast(errorMessage(error), 'error');

  return (
    <ToastContext value={toast}>
      {children}
      <div className="toasts" role="status" aria-live="polite">
        {toasts.map((x) => (
          <div
            key={x.id}
            className={'toast ' + x.type}
            style={
              x.leaving
                ? { transition: 'opacity .3s, transform .3s', opacity: 0, transform: 'translateY(8px)' }
                : undefined
            }
          >
            <i className={'bi ' + (x.type === 'error' ? 'bi-exclamation-circle' : 'bi-check2-circle')}></i>
            <span>{x.message}</span>
          </div>
        ))}
      </div>
    </ToastContext>
  );
}

export function useToast() {
  return useContext(ToastContext);
}
