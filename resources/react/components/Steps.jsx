import { Link } from 'react-router';
import { t } from '../lib/api.js';

const STEPS = [
  ['Basket', '/baskets'],
  ['Products', '/products'],
  ['Card', '/cards'],
  ['Delivery', '/checkout'],
];

// The four steps of building a gift, at the top of each step's page. Done steps link back.
export default function Steps({ current }) {
  return (
    <nav className="steps" aria-label={t('Gift steps')}>
      {STEPS.map(([label, url], i) => {
        const number = i + 1;
        return (
          <span key={url} className="step-group">
            {number > 1 && <span className="sep"></span>}
            {number < current ? (
              <Link to={url} className="done">
                <i>
                  <span className="bi bi-check"></span>
                </i>
                {t(label)}
              </Link>
            ) : number === current ? (
              <span className="current" aria-current="step">
                <i>{number}</i>
                {t(label)}
              </span>
            ) : (
              <span>
                <i>{number}</i>
                {t(label)}
              </span>
            )}
          </span>
        );
      })}
    </nav>
  );
}
