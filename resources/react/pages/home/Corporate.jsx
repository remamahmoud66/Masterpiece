import { t } from '../../lib/api.js';

// The business line: Eid, new hires, client thank-yous.
export default function Corporate() {
  return (
    <section className="corporate" id="corporate">
      <img
        src="/images/photos/baskets/walnut-slide-box-2-sm.webp"
        srcSet="/images/photos/baskets/walnut-slide-box-2-sm.webp 600w, /images/photos/baskets/walnut-slide-box-2.webp 900w"
        sizes="100vw"
        alt=""
        loading="lazy"
        decoding="async"
      />
      <div className="container">
        <span className="eyebrow">{t('For companies')}</span>
        <h2 className="title">{t('Corporate gifting,')} <span className="it" style={{ color: '#f0c2ad' }}>{t('made personal.')}</span></h2>
        <p>{t('Eid, new hires, client thank-yous: one brief, dozens of baskets — each with its own handwritten QR card and your logo on the wrap.')}</p>
        <div className="corporate-stats">
          <div><b>20+</b><span>{t('baskets per order')}</span></div>
          <div><b>{t('48h')}</b><span>{t('to deliver')}</span></div>
          <div><b>12</b><span>{t('cities covered')}</span></div>
        </div>
      </div>
    </section>
  );
}
