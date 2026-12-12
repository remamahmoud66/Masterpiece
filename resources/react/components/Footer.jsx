import { useState } from 'react';
import { Link } from 'react-router';
import Logo from './Logo.jsx';
import { api, isArabic, t } from '../lib/api.js';
import { useToast } from '../context/ToastContext.jsx';

export default function Footer() {
  const toast = useToast();
  const contact = window.SALLA.contact;
  const [email, setEmail] = useState('');
  const [note, setNote] = useState(null); // the answer from the server replaces the small print
  const [sending, setSending] = useState(false);

  // POST /api/newsletter: the email is saved for the admin (Subscribers page)
  async function subscribe(e) {
    e.preventDefault();
    setSending(true);
    try {
      const res = await api('POST', '/api/newsletter', { email });
      setNote(res.message);
      setEmail('');
    } catch (err) {
      toast.error(err);
    }
    setSending(false);
  }

  return (
    <footer className="footer">
      <div className="container">
        <div className="footer-news">
          <h2>{t('Thoughtful gifting, delivered to your inbox.')}</h2>
          <div>
            <form onSubmit={subscribe} noValidate>
              <input
                type="email"
                name="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder={t('Your email')}
                aria-label={t('Your email')}
                dir="ltr"
              />
              <button type="submit" disabled={sending}>
                {t('Subscribe')}
              </button>
            </form>
            <p className={'news-note' + (note ? ' ok' : '')}>
              {note || t('New baskets, seasonal offers and Eid collections — about twice a month. No spam.')}
            </p>
          </div>
        </div>
        <div className="footer-top">
          <div>
            <Link to="/" className="brand">
              <Logo />
              <span className="wordmark">{isArabic ? 'سلة' : 'Salla'}</span>
            </Link>
            <p>{t('Gift baskets built by you, packed by hand in Amman, delivered anywhere in Jordan.')}</p>
          </div>
          <div>
            <h3 className="footer-h">{t('Shop')}</h3>
            <ul>
              <li>
                <Link to="/baskets">{t('Baskets')}</Link>
              </li>
              <li>
                <Link to="/products">{t('Products')}</Link>
              </li>
              <li>
                <Link to="/#ready-made">{t('Ready-made gifts')}</Link>
              </li>
            </ul>
          </div>
          <div>
            <h3 className="footer-h">{t('Account')}</h3>
            <ul>
              <li>
                <Link to="/my-basket">{t('My Basket')}</Link>
              </li>
              <li>
                <Link to="/favorites">{t('Favorites')}</Link>
              </li>
              <li>
                <Link to="/occasions">{t('My occasions')}</Link>
              </li>
              <li>
                <Link to="/profile">{t('My Profile')}</Link>
              </li>
            </ul>
          </div>
          <div>
            <h3 className="footer-h">{t('Contact')}</h3>
            <ul>
              <li>
                <a href={'mailto:' + contact.email}>{contact.email}</a>
              </li>
              {contact.phone && (
                <li>
                  <a href={'tel:' + contact.phone.replaceAll(' ', '')} dir="ltr">
                    {contact.phone}
                  </a>
                </li>
              )}
              <li className="muted">{t('Amman, Jordan · 9am – 9pm')}</li>
            </ul>
          </div>
        </div>
        <div className="footer-sign" aria-hidden="true">
          <Logo />
          <span className="fs-name">
            {[...'SALLA'].map((letter, i) => (
              <span key={i}>{letter}</span>
            ))}
          </span>
          <span className="fs-ar">سلّة</span>
        </div>
        <div className="footer-bottom">
          <span>
            © {new Date().getFullYear()} {t('Salla')}. {t('All rights reserved.')}
          </span>
          <span className="pay-icons" aria-label={t('Payment: cash on delivery or card through Stripe')}>
            <i className="bi bi-cash-coin" title={t('Cash on delivery')}></i>
            <i className="bi bi-stripe" title="Stripe"></i>
          </span>
        </div>
      </div>
    </footer>
  );
}
