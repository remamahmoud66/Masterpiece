import { useEffect, useRef, useState } from 'react';
import Modal from '../components/Modal.jsx';
import Money from '../components/Money.jsx';
import CardArt from './CardArt.jsx';
import { t } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

const SIZES = [2, 4, 7];

/**
 * The writing studio: write on the card with the mouse or a finger (a canvas over the card), type a message, or both.
 * draft: the words the customer already wrote on another design come with them (the words are theirs, not the card's).
 * Saving: POST /api/cart/card, with the handwriting as a PNG.
 */
export default function WritingStudio({ card, draft, onDraft, onClose, onSaved }) {
  const { change } = useCart();
  const toast = useToast();
  const baseInk = card.design?.ink || card.ink_color;
  const inks = [baseInk, '#B8532F', '#1F3A5F', '#2B1D16'];
  const [message, setMessage] = useState(draft.message || '');
  const [sender, setSender] = useState(draft.sender_name || '');
  const [ink, setInk] = useState(baseInk);
  const [size, setSize] = useState(4);
  const [wrote, setWrote] = useState(false); // something was written by hand
  const [preview, setPreview] = useState({ message, sender });
  const canvasRef = useRef(null);
  const stageRef = useRef(null);
  const pen = useRef({ drawing: false, last: null });

  // the canvas is twice the size it shows, so the PNG stays sharp
  useEffect(() => {
    const canvas = canvasRef.current;
    const rect = stageRef.current.getBoundingClientRect();
    canvas.width = rect.width * 2;
    canvas.height = rect.height * 2;
    const ctx = canvas.getContext('2d');
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
  }, []);

  // the drawn card redraws a moment after typing stops (not on every key)
  useEffect(() => {
    const timer = setTimeout(() => setPreview({ message, sender: sender.trim() }), 120);
    onDraft({ message, sender_name: sender });
    return () => clearTimeout(timer);
  }, [message, sender]);

  function point(e) {
    const rect = canvasRef.current.getBoundingClientRect();
    return { x: (e.clientX - rect.left) * 2, y: (e.clientY - rect.top) * 2 };
  }

  function down(e) {
    pen.current = { drawing: true, last: point(e) };
    canvasRef.current.setPointerCapture(e.pointerId);
  }

  function move(e) {
    if (!pen.current.drawing) return;
    const ctx = canvasRef.current.getContext('2d');
    const p = point(e);
    ctx.strokeStyle = ink;
    ctx.lineWidth = size * 2 * (e.pressure && e.pressure !== 0.5 ? e.pressure * 1.6 : 1); // a pen with pressure writes thicker
    ctx.beginPath();
    ctx.moveTo(pen.current.last.x, pen.current.last.y);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    pen.current.last = p;
    if (!wrote) setWrote(true);
  }

  function clear() {
    const canvas = canvasRef.current;
    canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
    setWrote(false);
  }

  async function save(e) {
    e.preventDefault();
    const body = {
      source: 'template',
      card_design_id: card.id,
      message: message.trim(),
      sender_name: sender.trim(),
      drawing: wrote ? canvasRef.current.toDataURL('image/png') : null,
    };
    if (!body.message && !body.drawing) {
      toast(t('Write a message or draw on the card first.'), 'error');
      return;
    }
    try {
      await change('POST', '/api/cart/card', body);
      onSaved(
        card.design ? (
          <CardArt design={card.design} message={body.message} sender={body.sender_name} />
        ) : (
          <img src={card.images[0]} alt="" />
        ),
      );
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <Modal onClose={onClose} labelledBy="studio-title">
      <div className="studio">
        <div>
          <div className="stage" ref={stageRef}>
            {card.design ? (
              <CardArt design={card.design} message={preview.message} sender={preview.sender} className="svg-card" />
            ) : (
              <>
                <img src={card.images[0]} alt="" />
                <div className="message" style={{ color: card.ink_color }}>
                  {preview.message}
                  {preview.sender && <span className="from">— {preview.sender}</span>}
                </div>
              </>
            )}
            <canvas
              ref={canvasRef}
              onPointerDown={down}
              onPointerMove={move}
              onPointerUp={() => {
                pen.current.drawing = false;
              }}
              onPointerLeave={() => {
                pen.current.drawing = false;
              }}
            ></canvas>
            <span className="pen-hint" style={wrote ? { opacity: 0 } : undefined}>
              <i className="bi bi-pen"></i> {t('Write on the card')}
            </span>
          </div>
          <div className="toolbar">
            {inks.map((color) => (
              <button
                key={color}
                type="button"
                className={'swatch' + (ink === color ? ' on' : '')}
                style={{ background: color }}
                onClick={() => setInk(color)}
                aria-label={t('Ink color')}
                aria-pressed={ink === color}
              ></button>
            ))}
            <span className="swatch-gap"></span>
            {SIZES.map((s) => (
              <button
                key={s}
                type="button"
                className={'size-btn' + (size === s ? ' on' : '')}
                onClick={() => setSize(s)}
                aria-label={t('Pen size')}
                aria-pressed={size === s}
              >
                <i style={{ width: s + 2, height: s + 2 }}></i>
              </button>
            ))}
            <button type="button" className="clear" onClick={clear}>
              {t('Clear handwriting')}
            </button>
          </div>
        </div>
        <div>
          <span className="eyebrow">{card.category}</span>
          <h2 id="studio-title">{card.name}</h2>
          <p className="sub">{t('Write by hand, type below, or both. It all appears on the card.')}</p>
          <form className="studio-form" onSubmit={save}>
            <div className="field">
              <label htmlFor="studio-message">{t('Your message')}</label>
              <textarea
                id="studio-message"
                className="textarea"
                maxLength={400}
                value={message}
                onChange={(e) => setMessage(e.target.value)}
                placeholder={t('For you. Just because.')}
              ></textarea>
            </div>
            <div className="field">
              <label htmlFor="studio-sender">{t('From')}</label>
              <input
                id="studio-sender"
                className="input"
                maxLength={80}
                value={sender}
                onChange={(e) => setSender(e.target.value)}
                placeholder={t('Your name')}
              />
            </div>
            <div className="price-line">
              <span>{t('Card + QR on the wrap')}</span>
              <span className="price">
                <Money value={card.price} />
              </span>
            </div>
            <button className="btn btn-accent btn-block" type="submit">
              {t('Done')} <i className="bi bi-check2"></i>
            </button>
          </form>
        </div>
      </div>
    </Modal>
  );
}
