import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router';
import Steps from '../components/Steps.jsx';
import GiftSummary from '../components/GiftSummary.jsx';
import DeliveryMap, { CITIES } from '../components/DeliveryMap.jsx';
import { api, t } from '../lib/api.js';
import { dateLocale, initials, isoDay, nextDays } from '../lib/format.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

const ADDRESS_FIELDS = [
  'city',
  'area',
  'street',
  'building',
  'floor',
  'address_notes',
  'latitude',
  'longitude',
  'delivery_date',
];

// which step holds each field: a refused order opens the step of its first mistake
const STEP_OF = {
  recipient_name: 1,
  recipient_phone: 1,
  city: 2,
  area: 2,
  street: 2,
  building: 2,
  floor: 2,
  address_notes: 2,
  latitude: 2,
  longitude: 2,
  delivery_date: 3,
  payment_method: 4,
};

// One labelled field with its error underneath (the error comes from Laravel's validation, or from "Continue").
function Field({ name, label, error, wide, children }) {
  return (
    <div className={'field' + (wide ? ' span-2' : '')}>
      {label && <label htmlFor={name}>{label}</label>}
      {children}
      {error && <p className="error">{error}</p>}
    </div>
  );
}

/**
 * One step of the delivery form. Only one is open at a time:
 *   open     its fields, then "Continue"
 *   done     one line that says what was chosen, and "Change"
 *   waiting  only its title (not reached yet)
 */
function Step({ id, num, title, hint, state, summary, onEdit, children }) {
  return (
    <section className={'ck-step ' + state} id={id}>
      <div className="ck-head">
        <span className="num">{num}</span>
        <h2>{title}</h2>
        <p>{hint}</p>
      </div>
      <div className="ck-body">
        {state === 'open' && children}
        {state === 'done' && (
          <div className="ck-done">
            <span>
              <i className="bi bi-check2" aria-hidden="true"></i>
              {summary}
            </span>
            <button type="button" className="ck-edit" onClick={onEdit} aria-label={t('Change') + ' — ' + title}>
              {t('Change')}
            </button>
          </div>
        )}
      </div>
    </section>
  );
}

/**
 * The gift tag beside the form: it fills in while the customer types, like the label tied to the basket.
 * Nothing here is sent; it only shows back what the form says.
 */
function GiftTag({ name, place, day, sender }) {
  return (
    <div className="gift-tag" aria-label={t('Gift tag')}>
      <span className="tag-hole" aria-hidden="true"></span>
      <span className="tag-for">{t('For')}</span>
      <strong className={name ? undefined : 'empty'}>{name || t('Their name')}</strong>
      <p>
        <i className="bi bi-geo-alt" aria-hidden="true"></i>
        {place}
      </p>
      <p>
        <i className="bi bi-calendar3" aria-hidden="true"></i>
        {day}
      </p>
      <em>{t('With love, from :name', { name: sender })}</em>
    </div>
  );
}

/**
 * Step 4: delivery. Who receives it, where, which day, how to pay: POST /api/orders.
 * "Let them choose": only the recipient's name and phone; they pick the address and the day from a private link.
 */
export default function Checkout() {
  usePageStyle('checkout');
  const navigate = useNavigate();
  const toast = useToast();
  const { cart, setCart } = useCart();
  const [page, setPage] = useState(null);
  const [form, setForm] = useState({
    delivery_mode: 'address',
    recipient_name: '',
    recipient_phone: '',
    city: 'Amman',
    area: '',
    street: '',
    building: '',
    floor: '',
    address_notes: '',
    delivery_date: '',
    payment_method: 'cash',
  });
  const [forMe, setForMe] = useState(false);
  const [pin, setPin] = useState(null);
  const [view, setView] = useState({ center: CITIES.Amman, zoom: 13 });
  const [pastChosen, setPastChosen] = useState(null);
  const [moreAddress, setMoreAddress] = useState(false); // street + directions, behind "+ Add …"
  const [open, setOpen] = useState(1); // the step being filled
  const [reached, setReached] = useState(1); // the furthest step reached so far
  const [errors, setErrors] = useState({});
  const [placing, setPlacing] = useState(false);

  // GET /api/pages/checkout. A gift with no basket or with a problem goes back to the step that fixes it.
  useEffect(() => {
    api('GET', '/api/pages/checkout')
      .then((res) => {
        if (res.back) {
          toast(res.message, 'error');
          navigate(res.back, { replace: true });
          return;
        }
        setPage(res);
        setForm((f) => ({ ...f, city: res.user.city, delivery_date: res.min_date }));
        if (CITIES[res.user.city]) setView({ center: CITIES[res.user.city], zoom: 13 });
      })
      .catch((err) => toast.error(err));
  }, []);

  if (!page)
    return (
      <div className="container">
        <Steps current={4} />
        <Skeleton height={420} className="checkout-wait" />
      </div>
    );

  // change some fields; a field that was red loses its error as soon as it changes
  function update(changes) {
    setForm({ ...form, ...changes });
    setErrors((old) => Object.fromEntries(Object.entries(old).filter(([k]) => !(k in changes))));
  }
  const set = (name) => (e) => update({ [name]: e.target.value });
  const recipientMode = form.delivery_mode === 'recipient';
  const cityName = page.cities.find((c) => c.value === form.city)?.name || form.city;
  const dayText = (iso) =>
    new Date(iso + 'T00:00:00').toLocaleDateString(dateLocale, { weekday: 'long', day: 'numeric', month: 'long' });

  function chooseMode(mode) {
    update({ delivery_mode: mode });
    if (mode === 'recipient') setForMe(false);
  }

  // "the gift is for me": the customer's own name and phone
  function toggleForMe(e) {
    setForMe(e.target.checked);
    update({
      recipient_name: e.target.checked ? page.user.name : '',
      recipient_phone: e.target.checked ? page.user.phone || '' : '',
    });
  }

  function chooseCity(e) {
    update({ city: e.target.value });
    if (CITIES[e.target.value]) setView({ center: CITIES[e.target.value], zoom: 13 });
  }

  function choosePin(lat, lng, text) {
    setPin({ lat, lng, text });
    setErrors((old) => Object.fromEntries(Object.entries(old).filter(([k]) => !['latitude', 'street'].includes(k))));
  }

  // "send again to": fill the form from one of the last addresses (only when tapped)
  function sendAgain(past, i) {
    setForMe(false);
    setPastChosen(i);
    const next = { delivery_mode: 'address' };
    ['recipient_name', 'recipient_phone', 'area', 'street', 'building', 'floor', 'address_notes'].forEach((k) => {
      next[k] = past[k] || '';
    });
    if (past.city && CITIES[past.city]) next.city = past.city;
    update(next);
    if (past.latitude && past.longitude) {
      setPin({ lat: +past.latitude, lng: +past.longitude });
      setView({ center: [+past.latitude, +past.longitude], zoom: 16 });
    } else if (CITIES[next.city]) {
      setView({ center: CITIES[next.city], zoom: 13 });
    }
  }

  // open one step and bring it into view (scroll-margin in the CSS keeps it under the navbar)
  function openStep(step) {
    setOpen(step);
    setReached((r) => Math.max(r, step));
    setTimeout(
      () => document.querySelector('.ck-step.open')?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
      60,
    );
  }

  // what "Continue" needs before moving on; the server checks everything again when the order is placed
  function problems(step) {
    const found = {};
    if (step === 1) {
      if (!form.recipient_name.trim()) found.recipient_name = t('Write their name.');
      if (!/^07[789]\d{7}$/.test(form.recipient_phone.trim()))
        found.recipient_phone = t('Enter a Jordanian mobile number like 0791234567.');
    }
    if (step === 2) {
      if (!form.area.trim()) found.area = t('Write the area.');
      if (!form.building.trim()) found.building = t('Write the building number.');
      if (!pin && !form.street.trim()) found.street = t('Pin the place on the map, or write the street.');
    }
    return found;
  }

  function next(step) {
    const found = problems(step);
    if (Object.keys(found).length) {
      setErrors(found);
      if (found.street) setMoreAddress(true);
      setTimeout(() => document.querySelector('.ck-step.open .is-invalid')?.focus(), 30);
      return;
    }
    // the next step not finished yet ("let them choose" has no address and no day: straight to the payment)
    const order = recipientMode ? [1, 4] : [1, 2, 3, 4];
    openStep(order.find((s) => s > step && (s === 4 || s > reached || !complete(s))) ?? 4);
  }

  // a step whose answers are all there (the payment always has one chosen)
  function complete(step) {
    if (step === 3) return !!form.delivery_date;
    return Object.keys(problems(step)).length === 0;
  }

  async function placeOrder() {
    const data = { ...form, latitude: pin ? pin.lat.toFixed(7) : '', longitude: pin ? pin.lng.toFixed(7) : '' };
    if (recipientMode) ADDRESS_FIELDS.forEach((k) => delete data[k]); // they fill these themselves
    setPlacing(true);
    setErrors({});
    try {
      const res = await api('POST', '/api/orders', data);
      const to = new URL(res.redirect, window.location.origin);
      api('GET', '/api/cart')
        .then(setCart)
        .catch(() => {}); // the gift was emptied by the order
      if (to.pathname.startsWith('/orders/')) navigate(to.pathname);
      else window.location.assign(to.href); // card payment: Stripe's page
    } catch (err) {
      const found = Object.fromEntries(Object.entries(err.errors || {}).map(([k, v]) => [k, v[0]]));
      setErrors(found);
      toast.error(err);
      setPlacing(false);
      // open the step with the first mistake, then put the cursor in that field
      const steps = Object.keys(found)
        .map((k) => STEP_OF[k])
        .filter(Boolean);
      if (steps.length) {
        const first = Math.min(...steps);
        if (found.street || found.address_notes) setMoreAddress(true);
        setOpen(first);
        setReached((r) => Math.max(r, first));
      }
      setTimeout(() => {
        const field = document.querySelector('.is-invalid');
        field?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        field?.focus({ preventScroll: true });
      }, 80);
    }
  }

  const invalid = (name) => (errors[name] ? ' is-invalid' : '');
  // a step already reached but left half-filled still shows as a line, saying so, with "Change" to finish it
  const stateOf = (step) => (open === step ? 'open' : step <= reached ? 'done' : 'waiting');
  const nextButton = (step) => (
    <button type="button" className="btn btn-ghost ck-next" onClick={() => next(step)}>
      {t('Continue')} <i className="bi bi-arrow-right" aria-hidden="true"></i>
    </button>
  );

  // what each finished step says in its one line
  const placeText =
    [form.area, cityName].filter(Boolean).join(t(', ')) +
    (form.building ? ' · ' + t('Bldg') + ' ' + form.building : '');
  const summaries = {
    1:
      form.recipient_name +
      (form.recipient_phone ? ' · ' + form.recipient_phone : '') +
      (recipientMode ? ' · ' + t('They choose the place and day') : ''),
    2: placeText + (pin ? ' · ' + t('Pinned on the map') : ''),
    3: form.delivery_date ? dayText(form.delivery_date) : '',
    4: form.payment_method === 'card' ? t('Bank card') : t('Cash on delivery'),
  };
  [1, 2, 3].forEach((step) => {
    if (!complete(step)) summaries[step] = t('Not finished yet');
  });
  const sender = cart?.card?.sender_name || page.user.name.split(' ')[0];

  return (
    <div className="container">
      <title>{t('Delivery') + ' · ' + t('Salla')}</title>
      <Steps current={4} />

      <div className="page-head">
        <div>
          <span className="eyebrow">{t('Step 4 of 4')}</span>
          <h1 className="title">
            {t('Where should it')} <span className="it">{t('arrive?')}</span>
          </h1>
          <p>
            {t('We deliver anywhere in Jordan for a flat 2 JOD. Fresh items are packed on the morning of delivery.')}
          </p>
        </div>
      </div>

      <div className="checkout">
        <form className={recipientMode ? 'mode-recipient' : undefined} noValidate onSubmit={(e) => e.preventDefault()}>
          <Step
            num="01"
            title={t('Recipient')}
            hint={t('Who should we hand it to?')}
            state={stateOf(1)}
            summary={summaries[1]}
            onEdit={() => openStep(1)}
          >
            <div className="choices delivery-choices" role="radiogroup" aria-label={t('How should we deliver?')}>
              <label className="choice">
                <input
                  type="radio"
                  name="delivery_mode"
                  value="address"
                  checked={!recipientMode}
                  onChange={() => chooseMode('address')}
                />
                <strong>{t('I know the address')}</strong>
                <small>{t('Write the address and choose the day yourself.')}</small>
              </label>
              <label className="choice">
                <input
                  type="radio"
                  name="delivery_mode"
                  value="recipient"
                  checked={recipientMode}
                  onChange={() => chooseMode('recipient')}
                />
                <strong>
                  {t('Let them choose')}
                  <span className="new">{t('New')}</span>
                </strong>
                <small>
                  {t(
                    'Only their name and number. They get a private link and pick where and when, so the surprise stays.',
                  )}
                </small>
              </label>
            </div>

            {page.past_addresses.length > 0 && (
              <div className="send-again">
                <span className="send-again-label">{t('Send again to')}</span>
                <div className="past-cards">
                  {page.past_addresses.map((past, i) => (
                    <button
                      key={i}
                      type="button"
                      className={'past-card' + (pastChosen === i ? ' on' : '')}
                      onClick={() => sendAgain(past, i)}
                      aria-pressed={pastChosen === i}
                    >
                      <span className="mono" aria-hidden="true">
                        {initials(past.recipient_name)}
                      </span>
                      <span>
                        <b>{past.recipient_name}</b>
                        <small>{past.area}</small>
                      </span>
                    </button>
                  ))}
                </div>
              </div>
            )}

            <div className="form-grid">
              <Field name="recipient_name" label={t('Full name')} error={errors.recipient_name}>
                <input
                  className={'input' + invalid('recipient_name')}
                  aria-invalid={!!errors.recipient_name}
                  id="recipient_name"
                  value={form.recipient_name}
                  onChange={set('recipient_name')}
                  required
                  maxLength={120}
                  autoComplete="name"
                />
              </Field>
              <Field name="recipient_phone" label={t('Phone number')} error={errors.recipient_phone}>
                <input
                  className={'input' + invalid('recipient_phone')}
                  aria-invalid={!!errors.recipient_phone}
                  id="recipient_phone"
                  value={form.recipient_phone}
                  onChange={set('recipient_phone')}
                  required
                  placeholder="07XXXXXXXX"
                  dir="ltr"
                  inputMode="tel"
                  autoComplete="tel"
                />
              </Field>
            </div>
            <label className="for-me">
              <input type="checkbox" checked={forMe} onChange={toggleForMe} /> {t('The gift is for me')}
            </label>
            <div className="recipient-how">
              <strong>{t('How it works')}</strong>
              <ol>
                <li>{t('You place the order now (the price is the same).')}</li>
                <li>{t('We give you a private link. Send it to them on WhatsApp.')}</li>
                <li>{t('They pin their address on the map and pick a day within 30 days.')}</li>
                <li>{t('We email you the moment they choose. They never see the price.')}</li>
              </ol>
            </div>
            {nextButton(1)}
          </Step>

          <Step
            id="sec-address"
            num="02"
            title={t('Address')}
            hint={t('Pin it on the map, we ask only what the map cannot tell.')}
            state={stateOf(2)}
            summary={summaries[2]}
            onEdit={() => openStep(2)}
          >
            <div className="form-grid">
              <Field name="city" label={t('City')} error={errors.city} wide>
                <select
                  className={'select' + invalid('city')}
                  aria-invalid={!!errors.city}
                  id="city"
                  value={form.city}
                  onChange={chooseCity}
                  required
                >
                  {page.cities.map((c) => (
                    <option key={c.value} value={c.value}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </Field>
              <div className="field span-2">
                <DeliveryMap view={view} pin={pin} onPin={choosePin} onError={(message) => toast(message, 'error')} />
                {errors.latitude && <p className="error">{errors.latitude}</p>}
              </div>
            </div>
            <div className="form-grid address-short">
              <Field name="area" label={t('Area / neighborhood')} error={errors.area}>
                <input
                  className={'input' + invalid('area')}
                  aria-invalid={!!errors.area}
                  id="area"
                  value={form.area}
                  onChange={set('area')}
                  required
                  maxLength={100}
                  placeholder={t('e.g. Abdoun')}
                />
              </Field>
              <Field name="building" label={t('Building number')} error={errors.building}>
                <input
                  className={'input' + invalid('building')}
                  aria-invalid={!!errors.building}
                  id="building"
                  value={form.building}
                  onChange={set('building')}
                  required
                  maxLength={30}
                />
              </Field>
              <Field name="floor" label={t('Floor (optional)')} error={errors.floor}>
                <input
                  className={'input' + invalid('floor')}
                  aria-invalid={!!errors.floor}
                  id="floor"
                  value={form.floor}
                  onChange={set('floor')}
                  maxLength={20}
                />
              </Field>
            </div>
            {moreAddress || form.street || form.address_notes || errors.street || errors.address_notes ? (
              <div className="form-grid after-choices">
                <Field name="street" label={pin ? t('Street (optional)') : t('Street')} error={errors.street} wide>
                  <input
                    className={'input' + invalid('street')}
                    aria-invalid={!!errors.street}
                    id="street"
                    value={form.street}
                    onChange={set('street')}
                    maxLength={120}
                  />
                </Field>
                <Field name="address_notes" label={t('Extra directions (optional)')} error={errors.address_notes} wide>
                  <textarea
                    className={'textarea' + invalid('address_notes')}
                    aria-invalid={!!errors.address_notes}
                    id="address_notes"
                    value={form.address_notes}
                    onChange={set('address_notes')}
                    maxLength={500}
                    rows={1}
                    placeholder={t('Near the pharmacy, blue gate, call on arrival…')}
                  ></textarea>
                </Field>
              </div>
            ) : (
              <button type="button" className="ck-more" onClick={() => setMoreAddress(true)}>
                <i className="bi bi-plus" aria-hidden="true"></i>
                {t('Add the street or directions')}
              </button>
            )}
            {nextButton(2)}
          </Step>

          <Step
            id="sec-date"
            num="03"
            title={t('Delivery date')}
            hint={t('Fresh items are packed that morning.')}
            state={stateOf(3)}
            summary={summaries[3]}
            onEdit={() => openStep(3)}
          >
            <div className="date-chips">
              {nextDays(page.min_date, 5).map((date) => {
                const iso = isoDay(date);
                return (
                  <button
                    key={iso}
                    type="button"
                    className={form.delivery_date === iso ? 'on' : undefined}
                    onClick={() => update({ delivery_date: iso })}
                    aria-pressed={form.delivery_date === iso}
                  >
                    {date.toLocaleDateString(dateLocale, { weekday: 'short' })}
                    <b>{date.getDate()}</b>
                    {date.toLocaleDateString(dateLocale, { month: 'short' })}
                  </button>
                );
              })}
            </div>
            <div className="other-day">
              <label htmlFor="delivery_date">{t('Another day')}</label>
              <input
                type="date"
                className={'input' + invalid('delivery_date')}
                aria-invalid={!!errors.delivery_date}
                id="delivery_date"
                min={page.min_date}
                max={page.max_date}
                value={form.delivery_date}
                onChange={set('delivery_date')}
                required
              />
            </div>
            {errors.delivery_date && <p className="error">{errors.delivery_date}</p>}
            {nextButton(3)}
          </Step>

          <Step
            num={recipientMode ? '02' : '04'}
            title={t('Payment')}
            hint={t('Pay on delivery, or online.')}
            state={stateOf(4)}
            summary={summaries[4]}
            onEdit={() => openStep(4)}
          >
            <div className="choices">
              <label className="choice">
                <input
                  type="radio"
                  name="payment_method"
                  value="cash"
                  checked={form.payment_method === 'cash'}
                  onChange={set('payment_method')}
                />
                <strong>{t('Cash on delivery')}</strong>
                <small>{t('Pay the driver when the gift arrives.')}</small>
              </label>
              <label className={'choice' + (page.stripe ? '' : ' disabled')}>
                <input
                  type="radio"
                  name="payment_method"
                  value="card"
                  checked={form.payment_method === 'card'}
                  onChange={set('payment_method')}
                  disabled={!page.stripe}
                />
                <strong>{t('Bank card')}</strong>
                <small>{page.stripe ? t('Secure online payment page.') : t('Coming soon.')}</small>
              </label>
            </div>
            <p className="ck-last">{t('All set. Check the tag, then place the order.')}</p>
          </Step>
        </form>

        <aside>
          <GiftTag
            name={form.recipient_name.trim()}
            place={recipientMode ? t('They choose the place') : placeText || t('The address')}
            day={
              recipientMode ? t('They choose the day') : form.delivery_date ? dayText(form.delivery_date) : t('The day')
            }
            sender={sender}
          />
          <GiftSummary>
            <button type="button" className="btn btn-accent btn-block" onClick={placeOrder} disabled={placing}>
              {placing ? (
                <>
                  <i className="bi bi-hourglass-split"></i> {t('Placing your order…')}
                </>
              ) : (
                <>
                  <i className="bi bi-bag-check"></i> {t('Place order')}
                </>
              )}
            </button>
            <p className="hint text-center">
              <i className="bi bi-shield-check"></i> {t('You can cancel before we start preparing.')}
            </p>
          </GiftSummary>
        </aside>
      </div>
    </div>
  );
}
