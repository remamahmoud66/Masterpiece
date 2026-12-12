import { useEffect, useState } from 'react';
import { useParams } from 'react-router';
import DeliveryMap, { CITIES } from '../components/DeliveryMap.jsx';
import Field, { inputClass, withoutError } from '../components/Field.jsx';
import Logo from '../components/Logo.jsx';
import NotFound from './NotFound.jsx';
import { api, t } from '../lib/api.js';
import { dateLocale, isoDay, nextDays } from '../lib/format.js';
import useBodyClass from '../lib/useBodyClass.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

const longDay = (iso) =>
  new Date(iso + 'T00:00:00').toLocaleDateString(dateLocale, { weekday: 'long', day: 'numeric', month: 'long' });

/**
 * "Let them choose": the sender shared a private link; the recipient (no account) picks where and when
 * the gift arrives. They never see the price or what is inside. POST /api/gift/{token}/address
 */
export default function GiftRecipient() {
  usePageStyle('gift');
  useBodyClass('gift-page');
  const { token } = useParams();
  const toast = useToast();
  const [page, setPage] = useState(null);
  const [missing, setMissing] = useState(false);
  const [form, setForm] = useState(null);
  const [pin, setPin] = useState(null);
  const [view, setView] = useState(null);
  const [editing, setEditing] = useState(false); // the form is open (not yet chosen, or "Change")
  const [errors, setErrors] = useState({});
  const [sending, setSending] = useState(false);

  useEffect(() => {
    api('GET', '/api/pages/gift/' + encodeURIComponent(token))
      .then((res) => {
        const a = res.address;
        setPage(res);
        setForm({
          city: a.city || 'Amman',
          area: a.area || '',
          street: a.street || '',
          building: a.building || '',
          floor: a.floor || '',
          address_notes: a.address_notes || '',
          delivery_date: res.delivery_date || res.min_date,
        });
        if (a.latitude) {
          setPin({ lat: +a.latitude, lng: +a.longitude });
          setView({ center: [+a.latitude, +a.longitude], zoom: 16 });
        } else {
          setView({ center: CITIES[a.city] || CITIES.Amman, zoom: 13 });
        }
        setEditing(!res.confirmed);
      })
      .catch(() => setMissing(true));
  }, [token]);

  if (missing) return <NotFound />;
  if (!page)
    return (
      <main className="gr">
        <Skeleton height={420} />
      </main>
    );

  // change one field; its red error goes away
  const set = (name) => (e) => {
    setForm({ ...form, [name]: e.target.value });
    setErrors((old) => withoutError(old, name));
  };

  function chooseCity(e) {
    set('city')(e);
    if (CITIES[e.target.value]) setView({ center: CITIES[e.target.value], zoom: 13 });
  }

  // the next six days they can choose, as quick chips
  const days = nextDays(page.min_date, 6);

  async function send(e) {
    e.preventDefault();
    setSending(true);
    try {
      const res = await api('POST', '/api/gift/' + token + '/address', {
        ...form,
        latitude: pin ? pin.lat.toFixed(7) : '',
        longitude: pin ? pin.lng.toFixed(7) : '',
      });
      setPage({ ...page, confirmed: true, delivery_date: res.data.delivery_date });
      setEditing(false);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
      setErrors(err.errors || {});
      toast.error(err);
    }
    setSending(false);
  }

  return (
    <main className="gr">
      <title>{t('A gift is coming to you') + ' · ' + t('Salla')}</title>
      <meta name="robots" content="noindex" />

      <header className="gr-head">
        <svg className="gr-gift" viewBox="0 0 92 92" aria-hidden="true">
          <rect x="14" y="40" width="64" height="44" fill="#b8532f" />
          <rect x="10" y="28" width="72" height="16" fill="#c8653f" />
          <rect x="40" y="28" width="12" height="56" fill="#e7c79a" />
          <path
            d="M46 28 C30 4 12 14 22 24 C28 30 40 30 46 28Z M46 28 C62 4 80 14 70 24 C64 30 52 30 46 28Z"
            fill="#e7c79a"
          />
        </svg>
        <span className="eyebrow">{t('A gift is coming to you')}</span>
        <h1>{t(':name sent you a gift', { name: page.sender })}</h1>
        <p>
          {t(
            'It is a surprise, so we will not tell you what is inside. Just tell us where and when you would like it, and we will bring it to your door.',
          )}
        </p>
      </header>

      {!editing ? (
        <div className="gr-card gr-done">
          <i className="bi bi-check2-circle"></i>
          <h2>{t('All set!')}</h2>
          <p>{t('We will deliver your gift on')}</p>
          <div className="when">{page.delivery_date && longDay(page.delivery_date)}</div>
          {page.can_change && (
            <p className="change-line">
              <button type="button" className="link" onClick={() => setEditing(true)}>
                {t('Change the address or day')}
              </button>
            </p>
          )}
        </div>
      ) : (
        <form onSubmit={send} noValidate>
          <section className="gr-card">
            <h2>
              <i>1</i>
              {t('Where should we bring it?')}
            </h2>
            <div className="grid2">
              <Field name="city" label={t('City')} errors={errors}>
                <select
                  className={inputClass('select', errors, 'city')}
                  id="city"
                  value={form.city}
                  onChange={chooseCity}
                >
                  {page.cities.map((c) => (
                    <option key={c.value} value={c.value}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Field name="area" label={t('Area / neighborhood')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'area')}
                  id="area"
                  value={form.area}
                  onChange={set('area')}
                  maxLength={100}
                  placeholder={t('e.g. Abdoun')}
                />
              </Field>
              <Field name="street" label={t('Street')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'street')}
                  id="street"
                  value={form.street}
                  onChange={set('street')}
                  maxLength={120}
                />
              </Field>
              <Field name="building" label={t('Building number')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'building')}
                  id="building"
                  value={form.building}
                  onChange={set('building')}
                  maxLength={30}
                />
              </Field>
              <Field name="floor" label={t('Floor')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'floor')}
                  id="floor"
                  value={form.floor}
                  onChange={set('floor')}
                  maxLength={20}
                />
              </Field>
              <Field name="address_notes" label={t('Extra directions (optional)')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'address_notes')}
                  id="address_notes"
                  value={form.address_notes}
                  onChange={set('address_notes')}
                  maxLength={500}
                />
              </Field>
              <div className="field full">
                <label>{t('Pin the exact location')}</label>
                <DeliveryMap
                  view={view}
                  pin={pin}
                  onPin={(lat, lng, text) => setPin({ lat, lng, text })}
                  onError={(message) => toast(message, 'error')}
                />
                {errors.latitude && <p className="error">{errors.latitude[0]}</p>}
              </div>
            </div>
          </section>

          <section className="gr-card">
            <h2>
              <i>2</i>
              {t('Which day suits you?')}
            </h2>
            <div className="date-chips">
              {days.map((d) => {
                const iso = isoDay(d);
                return (
                  <button
                    key={iso}
                    type="button"
                    className={form.delivery_date === iso ? 'on' : undefined}
                    aria-pressed={form.delivery_date === iso}
                    onClick={() => set('delivery_date')({ target: { value: iso } })}
                  >
                    {d.toLocaleDateString(dateLocale, { weekday: 'short' })}
                    <b>{d.getDate()}</b>
                    {d.toLocaleDateString(dateLocale, { month: 'short' })}
                  </button>
                );
              })}
            </div>
            <Field name="delivery_date" errors={errors} className="field date-field">
              <input
                type="date"
                className={inputClass('input', errors, 'delivery_date')}
                aria-label={t('Which day suits you?')}
                min={page.min_date}
                max={page.max_date}
                value={form.delivery_date}
                onChange={set('delivery_date')}
              />
            </Field>
            <button type="submit" className="btn btn-accent btn-block gr-submit" disabled={sending}>
              <i className="bi bi-gift"></i> {t('Send it to me')}
            </button>
          </section>
        </form>
      )}

      <p className="gr-foot">
        <Logo /> {t('Wrapped with care by Salla')}
      </p>
    </main>
  );
}
