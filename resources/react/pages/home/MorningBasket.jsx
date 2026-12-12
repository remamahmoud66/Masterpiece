import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import mountWeave from '../../three/weave.js';
import { t } from '../../lib/api.js';

// the six pieces of the picture basket (public/images/spin/), in the order they drop in
const PIECES = ['tulips', 'juice', 'scarf', 'coffee', 'croissant', 'cheesecake'];
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * "Piece by piece": under the cover, the gingham basket of the first home page. A tall section whose stage stays on
 * screen while you scroll: each turn of the wheel drops the next piece into the basket, and three short steps light
 * beside it, written like the atelier's (the card) below. The basket on the start side, the words on the end side:
 * the mirror of the atelier. Reduced motion: the basket is shown full.
 * Where 3D can play well, a real 3D basket weaves itself here instead (three/weave.js, the quick version: one still
 * camera, no zoom), led by the scroll like the atelier's card: down, it is woven, filled and tied; up, it comes undone.
 * The three steps follow the making (weaving · filling · the ribbon). The picture basket stays as the fallback.
 */
export default function MorningBasket() {
  const sectionRef = useRef(null);
  const sceneRef = useRef(null);
  const filmRef = useRef(false);   // the 3D basket is playing: it lights the steps, not the scroll
  const progressRef = useRef(0);   // the scroll position, read by the 3D basket on each frame
  const [step, setStep] = useState(reduceMotion ? 2 : 0);

  useEffect(() => {
    const el = sectionRef.current;
    let ticking = false;
    function update() {
      ticking = false;
      const r = el.getBoundingClientRect();
      const p = reduceMotion ? 1 : Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - window.innerHeight)));
      el.style.setProperty('--p', p.toFixed(4));   // straight to the CSS, no re-render per frame
      progressRef.current = p;
      if (!filmRef.current) setStep(p < 0.36 ? 0 : p < 0.82 ? 1 : 2);   // the pieces fall while the second step is lit
    }
    const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    update();
    const stop = mountWeave(sceneRef.current, { quick: true, progress: () => progressRef.current, onShot: (i) => { if (i < 0) return; filmRef.current = true; setStep(i); } });
    return () => { window.removeEventListener('scroll', onScroll); window.removeEventListener('resize', onScroll); stop(); };
  }, []);

  const steps = [
    [t('Choose your basket'), t('Pick the one that suits the gift, and the person.')],
    [t('Fill it, piece by piece'), t('Flowers, juice, something warm, something sweet: all from our shop.')],
    [t('We bring it to their door'), t('Wrapped with care, ready to be opened.')],
  ];

  return (
    <section className="pick" ref={sectionRef} aria-label={t('How your basket is filled')}>
      <div className="pick-stage">
        <div className="spin-scene pick-scene" ref={sceneRef} aria-hidden="true">
          {/* the basket is drawn twice: whole behind, front wall on top, so the pieces sink in behind the rim */}
          <div className="sb">
            <div className="spin-shadow"></div>
            <img className="sb-back" src="/images/spin/basket.webp?v=2" alt="" width="900" height="1021" loading="lazy" />
            {PIECES.map((piece, i) => (
              <img key={piece} className={'spin-item si-' + piece} src={'/images/spin/' + piece + '.webp?v=2'} alt="" loading="lazy" style={{ '--i': i }} />
            ))}
            <img className="sb-front" src="/images/spin/basket.webp?v=2" alt="" width="900" height="1021" loading="lazy" />
          </div>
        </div>
        <div className="spin-copy pick-copy">
          <span className="eyebrow">{t('Piece by piece')}</span>
          <ol className="spin-steps">
            {steps.map(([title, text], i) => (
              <li key={i} data-step={i} className={i === step ? 'on' : undefined}><b>{title}</b><span>{text}</span></li>
            ))}
          </ol>
          <Link to="/baskets" className="btn btn-accent spin-cta">{t('Fill your basket')} <i className="bi bi-arrow-right"></i></Link>
        </div>
      </div>
    </section>
  );
}
