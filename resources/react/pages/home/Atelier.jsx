import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import mountCard from '../../three/card3d.js';
import { isArabic, t } from '../../lib/api.js';

const PIECES = ['tulips', 'juice', 'scarf', 'coffee', 'croissant', 'cheesecake'];
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * "The atelier": a tall section whose stage stays on screen while you scroll through it.
 * The scroll position (0 → 1, the CSS variable --p) moves through three steps; a real 3D card (three/card3d.js)
 * is written in front of you. Without WebGL the picture basket below plays instead.
 */
export default function Atelier() {
  const sectionRef = useRef(null);
  const [step, setStep] = useState(0);

  useEffect(() => {
    const spin = sectionRef.current;
    let ticking = false;
    function update() {
      ticking = false;
      const r = spin.getBoundingClientRect();
      const p = reduceMotion ? 1 : Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - window.innerHeight)));
      spin.style.setProperty('--p', p.toFixed(4)); // read once per frame, written straight to the CSS (no re-render)
      setStep(p < 0.3 ? 0 : p < 0.76 ? 1 : 2);
    }
    const onScroll = () => {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(update);
      }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    update();
    const stop = mountCard(spin);
    return () => {
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
      stop();
    };
  }, []);

  const steps = [
    [t('Choose your card'), t('Fine stationery, a drawn design, or one made for you by AI.')],
    [t('Write it in your hand'), t('With your mouse or your finger: your words, in your own handwriting.')],
    [
      t('Sealed as a QR, with your voice'),
      t('Record a voice message with the card. They scan the QR on the wrapping, read your words and hear you.'),
    ],
  ];

  return (
    <section className="spin" id="spin" ref={sectionRef} aria-label={t('How your card is written')}>
      <div className="spin-stage">
        <div className="spin-copy">
          <span className="eyebrow">{t('The atelier')}</span>
          <ol className="spin-steps">
            {steps.map(([title, text], i) => (
              <li key={i} data-step={i} className={i === step ? 'on' : undefined}>
                <b>{title}</b>
                <span>{text}</span>
              </li>
            ))}
          </ol>
          {/* the voice message: shown with the third step, so it is clear the card can carry your voice */}
          <div className={'spin-voice' + (step === 2 ? ' on' : '')} aria-hidden={step !== 2}>
            <span className="spin-voice-mic">
              <i className="bi bi-mic-fill"></i>
            </span>
            <span className="spin-voice-wave">
              {Array.from({ length: 18 }, (_, i) => (
                <i key={i} style={{ '--i': i, height: 6 + ((i * 37) % 18) + 'px' }}></i>
              ))}
            </span>
            <span className="spin-voice-text">{t('Your voice message, inside the card')}</span>
          </div>
          <Link to="/baskets" className="btn btn-accent spin-cta">
            {t('Start your gift')} <i className="bi bi-arrow-right"></i>
          </Link>
        </div>

        <div className="spin-scene" aria-hidden="true">
          {/* the basket is drawn twice: whole behind, front wall on top, so the pieces sink in behind the rim */}
          <div className="sb">
            <div className="spin-shadow"></div>
            <img
              className="sb-back"
              src="/images/spin/basket.webp?v=2"
              alt=""
              width="900"
              height="1021"
              loading="lazy"
            />
            {PIECES.map((piece, i) => (
              <img
                key={piece}
                className={'spin-item si-' + piece}
                src={'/images/spin/' + piece + '.webp?v=2'}
                alt=""
                loading="lazy"
                style={{ '--i': i }}
              />
            ))}
            <img
              className="sb-front"
              src="/images/spin/basket.webp?v=2"
              alt=""
              width="900"
              height="1021"
              loading="lazy"
            />
            <div className="sb-tag">
              <span>{isArabic ? 'سلة' : 'Salla'}</span>
              <small>{t('For you')}</small>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
