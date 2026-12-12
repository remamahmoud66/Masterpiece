import { Link } from 'react-router';
import { t } from '../lib/api.js';

// Something that does not exist (or is no longer sold), inside a React page.
export default function NotFound() {
  return (
    <section className="section">
      <div className="container" style={{ textAlign: 'center' }}>
        <title>{t('Page not found') + ' · ' + t('Salla')}</title>
        <h1 className="title">{t('Page not found')}</h1>
        <p className="muted">{t('It may have moved, or it is no longer in the shop.')}</p>
        <Link to="/" className="btn" style={{ marginTop: 18 }}>{t('Back to home')}</Link>
      </div>
    </section>
  );
}
