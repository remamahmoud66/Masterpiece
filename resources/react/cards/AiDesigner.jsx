import { useState } from 'react';
import Modal from '../components/Modal.jsx';
import Money from '../components/Money.jsx';
import CardArt from './CardArt.jsx';
import { api, t } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

/**
 * "Design my card": describe the card, POST /api/cards/ai-design draws a design (colours, motif, layout),
 * and the customer's message is written inside it live. "Done" saves it: POST /api/cart/card {source: 'ai'}.
 */
export default function AiDesigner({ price, onClose, onSaved }) {
  const { change } = useCart();
  const toast = useToast();
  const [description, setDescription] = useState('');
  const [message, setMessage] = useState('');
  const [sender, setSender] = useState('');
  const [design, setDesign] = useState(null);
  const [busy, setBusy] = useState(false);

  const chips = [
    t('Romantic, deep red, hearts'),
    t('Ramadan night, navy and gold'),
    t('Get well soon, calm green leaves'),
    t('Graduation, gold stars'),
  ];

  async function generate(e) {
    e.preventDefault();
    setBusy(true);
    try {
      const res = await api('POST', '/api/cards/ai-design', { description, message: message || null });
      setDesign(res.design);
      if (!message && res.design.message) setMessage(res.design.message);
    } catch (err) {
      toast.error(err);
    }
    setBusy(false);
  }

  async function done() {
    try {
      await change('POST', '/api/cart/card', {
        source: 'ai',
        design: { ...design, message },
        message: message || design.headline,
        sender_name: sender,
      });
      onSaved(<CardArt design={design} message={message} sender={sender} />);
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <Modal onClose={onClose} labelledBy="ai-title">
      <div className="studio">
        <div>
          <div className={'ai-result' + (busy ? ' ai-loading' : '')}>
            {design ? (
              <CardArt design={design} message={message} sender={sender} />
            ) : (
              <div className="placeholder">
                <i className="bi bi-magic"></i>
                <p>{t('Your design will appear here')}</p>
              </div>
            )}
          </div>
          <p className="hint">
            {t('Price: :price', { price: '' })}
            <Money value={price} />
          </p>
        </div>
        <div>
          <span className="eyebrow">{t('AI card designer')}</span>
          <h2 id="ai-title">
            {t('Describe your')} <span className="it">{t('dream card')}</span>
          </h2>
          <p className="sub">{t('Style, colors, illustrations, occasion… the more you say, the better.')}</p>
          <form className="studio-form" onSubmit={generate}>
            <div className="field">
              <textarea
                className="textarea"
                maxLength={500}
                required
                value={description}
                onChange={(e) => setDescription(e.target.value)}
                aria-label={t('Describe your') + ' ' + t('dream card')}
                placeholder={t('Soft pink birthday card with balloons, elegant and minimal')}
              ></textarea>
              <div className="chips">
                {chips.map((chip) => (
                  <button key={chip} type="button" onClick={() => setDescription(chip)}>
                    {chip}
                  </button>
                ))}
              </div>
            </div>
            <div className="field">
              <label htmlFor="ai-message">{t('Message on the card (optional)')}</label>
              <textarea
                id="ai-message"
                className="textarea textarea-short"
                maxLength={400}
                value={message}
                onChange={(e) => setMessage(e.target.value)}
              ></textarea>
            </div>
            <div className="field">
              <label htmlFor="ai-sender">{t('From')}</label>
              <input
                id="ai-sender"
                className="input"
                maxLength={80}
                value={sender}
                onChange={(e) => setSender(e.target.value)}
              />
            </div>
            <div className="button-row">
              <button className="btn btn-block" type="submit" disabled={busy}>
                {design ? (
                  <>
                    <i className="bi bi-arrow-repeat"></i> {t('Try again')}
                  </>
                ) : (
                  <>
                    <i className="bi bi-stars"></i> {t('Generate')}
                  </>
                )}
              </button>
              <button className="btn btn-accent btn-block" type="button" disabled={!design} onClick={done}>
                {t('Done')}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Modal>
  );
}
