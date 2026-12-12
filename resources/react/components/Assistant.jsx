import { Fragment, useEffect, useRef, useState } from 'react';
import { useLocation, useNavigate } from 'react-router';
import Money from './Money.jsx';
import { api, t } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

// The house bow: the assistant is part of the brand, not a generic chat bubble.
function Bow({ className, width }) {
  return (
    <svg
      className={className}
      viewBox="-90 -14 180 140"
      aria-hidden="true"
      fill="none"
      stroke="currentColor"
      strokeWidth={width}
      strokeLinecap="round"
      strokeLinejoin="round"
    >
      <path
        className="fab-loops"
        d="M0 40 C -30 -12, -98 -8, -80 31 C -67 59, -26 51, 0 40 C 26 51, 67 59, 80 31 C 98 -8, 30 -12, 0 40 Z"
      />
      <path className="fab-tails" d="M-2 44 C -10 72, -27 97, -46 118 M2 44 C 10 72, 27 97, 46 118" />
      <circle cx="0" cy="40" r="11" fill="currentColor" stroke="none" />
    </svg>
  );
}

/**
 * The gift assistant (the chat bubble with the house bow, in the corner of every page).
 * You tell it a budget and who the gift is for; POST /api/assistant builds a basket from what is in stock,
 * and "Use this basket" puts it in your gift.
 */
export default function Assistant() {
  const { pathname } = useLocation();
  const navigate = useNavigate();
  const { setCart } = useCart();
  const toast = useToast();
  const [open, setOpen] = useState(false);
  const [tipGone, setTipGone] = useState(false);
  const [messages, setMessages] = useState([]); // { who: 'me' | 'bot', text, suggestion }
  const [typing, setTyping] = useState(false);
  const [text, setText] = useState('');
  const chatRef = useRef(null);
  const inputRef = useRef(null);

  useEffect(() => {
    if (open) inputRef.current?.focus();
  }, [open]);

  // On phones the bow slides out of the way while the visitor scrolls down (so it never covers a product),
  // and comes back as soon as they scroll up or stop for a moment. The CSS does this only on small screens.
  const [tucked, setTucked] = useState(false);
  useEffect(() => {
    let last = window.scrollY;
    let rest;
    function onScroll() {
      const y = window.scrollY;
      setTucked(y > last && y > 200);
      last = y;
      clearTimeout(rest);
      rest = setTimeout(() => setTucked(false), 900);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => {
      window.removeEventListener('scroll', onScroll);
      clearTimeout(rest);
    };
  }, []);

  // the newest message is always in view
  useEffect(() => {
    if (chatRef.current) chatRef.current.scrollTop = chatRef.current.scrollHeight;
  }, [messages, typing]);

  async function ask(question) {
    setMessages((list) => [...list, { who: 'me', text: question }]);
    setTyping(true);
    try {
      const res = await api('POST', '/api/assistant', { message: question });
      setMessages((list) => [...list, { who: 'bot', text: res.reply, suggestion: res.suggestion }]);
    } catch (err) {
      setMessages((list) => [...list, { who: 'bot', text: err.message }]);
    }
    setTyping(false);
  }

  function send(e) {
    e.preventDefault();
    if (!text.trim()) return;
    ask(text.trim());
    setText('');
  }

  async function useSuggestion(s) {
    try {
      setCart(
        await api('POST', '/api/cart/load', {
          basket_id: s.basket.id,
          items: s.items.map((i) => ({ id: i.id, quantity: i.quantity })),
        }),
      );
      setOpen(false);
      navigate('/products');
    } catch (err) {
      toast.error(err);
    }
  }

  const quick = [t('Coffee lover, 30 JOD'), t('Breakfast for mum, 25 JOD'), t('Get well gift, 40 JOD')];

  return (
    <>
      <button
        type="button"
        className={'assistant-fab' + (tucked && !open ? ' tucked' : '')}
        aria-label={t('Gift assistant')}
        onClick={() => {
          setOpen(!open);
          setTipGone(true);
        }}
      >
        {/* a speech bubble with typing dots says "chat" at a glance; the little house bow on it says it is Salla's */}
        <svg className="fab-bubble" viewBox="0 0 64 60" aria-hidden="true">
          <path d="M18 6 H46 A12 12 0 0 1 58 18 V32 A12 12 0 0 1 46 44 H27 L15 55 V44 A12 12 0 0 1 6 32 V18 A12 12 0 0 1 18 6 Z" />
          <circle className="fab-dot" cx="22" cy="25" r="3.2" />
          <circle className="fab-dot" cx="32" cy="25" r="3.2" />
          <circle className="fab-dot" cx="42" cy="25" r="3.2" />
        </svg>
        <Bow className="fab-bow" width="10" />
      </button>

      {pathname === '/' && !tipGone && <div className="assistant-tip">{t('Need ideas? Tell me your budget')}</div>}

      {open && (
        <div className="assistant">
          <header>
            <span className="avatar assistant-avatar">
              <Bow width="9" />
            </span>
            <div>
              <b>{t('Salla gift assistant')}</b>
              <span>● {t('online')}</span>
            </div>
            <button type="button" className="icon-btn" onClick={() => setOpen(false)} aria-label={t('Close')}>
              <i className="bi bi-x-lg"></i>
            </button>
          </header>
          <div className="chat" ref={chatRef}>
            <div className="bubble bot">
              {t(
                'Hi! Tell me your budget and who the gift is for, and I will build a basket from what we have in stock today.',
              )}
            </div>
            <div className="quick">
              {quick.map((q) => (
                <button key={q} type="button" onClick={() => ask(q)}>
                  {q}
                </button>
              ))}
            </div>
            {messages.map((m, i) => (
              <Fragment key={i}>
                <div className={'bubble ' + m.who}>{m.text}</div>
                {m.suggestion && (
                  <div className="suggestion">
                    <div className="row">
                      <img src={m.suggestion.basket.image} alt="" />
                      <b>{m.suggestion.basket.name}</b>
                      <span>
                        <Money value={m.suggestion.basket.price} />
                      </span>
                    </div>
                    {m.suggestion.items.map((item) => (
                      <div className="row" key={item.id}>
                        <img src={item.image} alt="" />
                        {item.name}
                        {item.quantity > 1 && ' ×' + item.quantity}
                        <span>
                          <Money value={item.price * item.quantity} />
                        </span>
                      </div>
                    ))}
                    <div className="total">
                      <span>{t('Gift total')}</span>
                      <span>
                        <Money value={m.suggestion.total} />
                      </span>
                    </div>
                    <button type="button" className="btn btn-accent btn-sm" onClick={() => useSuggestion(m.suggestion)}>
                      {t('Use this basket')}
                    </button>
                  </div>
                )}
              </Fragment>
            ))}
            {typing && (
              <div className="bubble bot typing">
                <span></span>
                <span></span>
                <span></span>
              </div>
            )}
          </div>
          <form className="chat-form" onSubmit={send}>
            <input
              className="input"
              ref={inputRef}
              value={text}
              onChange={(e) => setText(e.target.value)}
              autoComplete="off"
              maxLength={400}
              placeholder={t('e.g. a sweet gift for 20 JOD')}
            />
            <button className="btn btn-accent" aria-label={t('Send')}>
              <i className="bi bi-send"></i>
            </button>
          </form>
        </div>
      )}
    </>
  );
}
