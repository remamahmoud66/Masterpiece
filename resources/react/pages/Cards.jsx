import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import Steps from '../components/Steps.jsx';
import GiftSummary from '../components/GiftSummary.jsx';
import Gallery from '../components/Gallery.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import Money from '../components/Money.jsx';
import CardArt from '../cards/CardArt.jsx';
import WritingStudio from '../cards/WritingStudio.jsx';
import AiDesigner from '../cards/AiDesigner.jsx';
import QrMoment from '../cards/QrMoment.jsx';
import VoiceRecorder from '../cards/VoiceRecorder.jsx';
import { api, t } from '../lib/api.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

/**
 * Step 3: the greeting card. Pick a design and write on it (WritingStudio), or have one drawn by AI (AiDesigner).
 * After saving, the card "becomes a QR code" (QrMoment) and the voice message is offered (VoiceRecorder).
 * Anyone can browse the designs; writing one needs a basket to tie it to.
 */
export default function Cards() {
  usePageStyle('cards');
  const { cart } = useCart();
  const toast = useToast();
  const navigate = useNavigate();
  const [categories, setCategories] = useState([]);
  const [aiPrice, setAiPrice] = useState(0);
  const [category, setCategory] = useState('');
  const [cards, setCards] = useState(null);
  const [dialog, setDialog] = useState(null); // { type: 'studio', card } | { type: 'ai' } | { type: 'qr', mini } | { type: 'voice' }
  const paged = usePaged(cards, category);
  const draft = useRef({}); // words typed and not saved yet, kept when another design is tried

  useEffect(() => {
    api('GET', '/api/pages/cards')
      .then((res) => {
        setCategories(res.categories);
        setAiPrice(res.ai_price);
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    api('GET', '/api/cards' + (category ? '?category=' + category : ''))
      .then((res) => setCards(res.data))
      .catch((err) => toast.error(err));
  }, [category]);

  // writing, designing or recording needs a basket first
  function needsBasket() {
    if (cart?.basket || cart?.ready_made) return false;
    toast(t('Choose a basket first — the card is tied to it.'), 'error');
    setTimeout(() => navigate('/baskets'), 1400);
    return true;
  }

  function openStudio(card) {
    if (!needsBasket()) setDialog({ type: 'studio', card });
  }

  function openVoice() {
    if (needsBasket()) return;
    if (!cart.card) {
      toast(t('Choose your card first, then add your voice.'), 'error');
      return;
    }
    if (!navigator.mediaDevices || !window.MediaRecorder) {
      toast(t('Your browser cannot record audio. Try Chrome or Safari.'), 'error');
      return;
    }
    setDialog({ type: 'voice' });
  }

  const close = () => setDialog(null);
  const saved = (mini) => setDialog({ type: 'qr', mini });

  return (
    <div className="container">
      <title>{t('Write the card') + ' · ' + t('Salla')}</title>
      <Steps current={3} />

      <div className="page-head">
        <div>
          <span className="eyebrow">{t('Step 3 of 4')}</span>
          <h1 className="title">
            {t('Say it in')} <span className="it">{t('your own hand')}</span>
          </h1>
          <p>
            {t(
              'Pick a card, write on it with your mouse or finger, and we print it as a QR code on the wrapping. They scan it and read your words.',
            )}
          </p>
        </div>
      </div>

      {/* the bespoke card: light, and impossible to miss */}
      <section className="bespoke" aria-labelledby="bespoke-title">
        <div className="bespoke-paper" aria-hidden="true">
          <span></span>
          <span>
            <i>✦</i>
          </span>
        </div>
        <div className="bespoke-copy">
          <span className="bespoke-eyebrow">{t('Designed for you')} · AI</span>
          <h2 id="bespoke-title">
            {t('Can’t find the one?')} <em>{t('We’ll draw it.')}</em>
          </h2>
          <p>{t('Describe the occasion, the mood and the colors — you get a card no one else has.')}</p>
        </div>
        <button type="button" className="bespoke-btn" onClick={() => !needsBasket() && setDialog({ type: 'ai' })}>
          <span aria-hidden="true">✦</span> {t('Design my card')}
        </button>
      </section>

      <div className="shop">
        <aside className="filters">
          <div>
            <h2>{t('Occasion')}</h2>
            <div className="filter-list">
              <button type="button" className={category === '' ? 'active' : undefined} onClick={() => setCategory('')}>
                <i className="bi bi-grid"></i>
                {t('All')}
              </button>
              {categories.map((c) => (
                <button
                  key={c.slug}
                  type="button"
                  className={category === c.slug ? 'active' : undefined}
                  onClick={() => setCategory(c.slug)}
                >
                  <i className={'bi ' + c.icon}></i>
                  {c.name}
                </button>
              ))}
            </div>
          </div>
        </aside>

        <section ref={paged.anchorRef}>
          <div className="cards" id="cards">
            {cards === null && Array.from({ length: 6 }, (_, i) => <Skeleton key={i} minHeight={260} />)}
            {paged.items?.map((c, i) => {
              const chosen = cart?.card?.name === c.name;
              return (
                <article key={c.id} className={'item card-item' + (chosen ? ' selected' : '')}>
                  {c.design ? (
                    <div className="gallery card-art">
                      <CardArt design={c.design} />
                    </div>
                  ) : (
                    <Gallery images={c.images} alt={c.name} first={i < 4} />
                  )}
                  <div className="item-body">
                    <div className="item-meta">
                      <span>{c.category}</span>
                    </div>
                    <h2 className="item-name">{c.name}</h2>
                    <div className="item-row">
                      <span className="price">
                        <Money value={c.price} />
                      </span>
                      <button
                        type="button"
                        className={'btn btn-sm' + (chosen ? ' btn-accent' : '')}
                        onClick={() => openStudio(c)}
                        aria-label={(chosen ? t('Edit') : t('Add')) + ' — ' + c.name}
                      >
                        <i className="bi bi-pen"></i> {chosen ? t('Edit') : t('Add')}
                      </button>
                    </div>
                  </div>
                </article>
              );
            })}
          </div>
          <Pager {...paged} />
        </section>

        <aside className="summary-col">
          <GiftSummary next="/checkout" nextLabel={t('Next: delivery')} requireValid>
            {/* skipping the card is allowed; once there is one, the voice is offered for it */}
            {!cart?.card && (
              <Link className="btn btn-ghost btn-block" to="/checkout">
                {t('Skip the card')}
              </Link>
            )}
            {cart?.card && !cart.card.voice && (
              <button type="button" className="btn btn-ghost btn-block" onClick={openVoice}>
                <i className="bi bi-mic"></i> {t('Add your voice to it')} · {t('Free')}
              </button>
            )}
          </GiftSummary>
        </aside>
      </div>

      {dialog?.type === 'studio' && (
        <WritingStudio
          card={dialog.card}
          // the words come along: the ones on this card if it is the chosen one, else what was typed, else the saved card's
          draft={
            cart?.card?.name === dialog.card.name
              ? cart.card
              : draft.current.message !== undefined
                ? draft.current
                : cart?.card || {}
          }
          onDraft={(words) => {
            draft.current = words;
          }}
          onClose={close}
          onSaved={saved}
        />
      )}
      {dialog?.type === 'ai' && <AiDesigner price={aiPrice} onClose={close} onSaved={saved} />}
      {dialog?.type === 'qr' && <QrMoment mini={dialog.mini} onClose={close} onVoice={openVoice} />}
      {dialog?.type === 'voice' && <VoiceRecorder onClose={close} />}
    </div>
  );
}
