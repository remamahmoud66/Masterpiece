import { Link } from 'react-router';
import Modal from '../components/Modal.jsx';
import Qr from './Qr.jsx';
import { t } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';

// After a card is saved: "your card is now a QR code on the wrap", and the voice offered as an extra for this card.
export default function QrMoment({ mini, onClose, onVoice }) {
  const { cart } = useCart();
  const hasVoice = cart?.card?.voice;
  const sample = (window.SALLA.publicUrl || window.location.origin) + '/card/preview';

  return (
    <Modal onClose={onClose} size="sm" labelledBy="qr-title">
      <div className="qr-moment">
        <span className="eyebrow">{t('Saved')}</span>
        <h2 id="qr-title" className="title qr-title">
          {t('Your card is now a')} <span className="it">{t('QR code')}</span>
        </h2>
        <div className="pair">
          <div className="mini">{mini}</div>
          <i className="bi bi-arrow-right arrow"></i>
          <div className="qr-tag">
            <Qr text={sample} />
            <small>{t('Scan me')}</small>
          </div>
        </div>
        <p className="muted qr-lead">
          {t(
            'We tie this tag to the transparent wrapping. When they scan it, your card opens on their phone. The real code is created with your order.',
          )}
        </p>
        <div className="voice-offer">
          <span className="voice-offer-wave" aria-hidden="true">
            {Array.from({ length: 9 }, (_, i) => (
              <i key={i}></i>
            ))}
          </span>
          <div>
            <b>{hasVoice ? t('Your voice is on the card') : t('Add your voice to it')}</b>
            <span>
              {t('They hear you the moment they open the card.')} · {t('Free')}
            </span>
          </div>
          <button type="button" className="voice-offer-btn" onClick={onVoice}>
            {hasVoice ? t('Record again') : t('Record')}
          </button>
        </div>
        <Link className="btn btn-accent" to="/checkout">
          {t('Next: delivery')} <i className="bi bi-arrow-right"></i>
        </Link>
      </div>
    </Modal>
  );
}
