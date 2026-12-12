import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import Field, { inputClass, withoutError } from '../../components/Field.jsx';
import { api, t, tc } from '../../lib/api.js';
import { dateLocale } from '../../lib/format.js';
import usePageStyle from '../../lib/usePageStyle.js';
import { useToast } from '../../context/ToastContext.jsx';
import Skeleton from '../../components/Skeleton.jsx';

const EMPTY = { person_name: '', relation: '', type: 'birthday', day: 1, month: 1, remind_days: 7, note: '' };
const monthFormat = new Intl.DateTimeFormat(dateLocale, { month: 'short' }); // same month names as the server
const DAYS = Array.from({ length: 31 }, (_, i) => i + 1);

// "Today!", "Tomorrow" or "In 12 days"
function soonText(daysLeft) {
  if (daysLeft === 0) return t('Today!');
  if (daysLeft === 1) return t('Tomorrow');
  return tc('In :count day|In :count days', daysLeft);
}

/**
 * My occasions: family and friends' dates. We e-mail a reminder a few days before, with gift ideas.
 * The list comes from /api/occasions; the same form adds a new date or edits one (editing = its id is set).
 */
export default function Occasions() {
  usePageStyle('account');
  const toast = useToast();
  const formRef = useRef(null);
  const [choices, setChoices] = useState(null); // occasion types, months, reminder options (in the visitor's language)
  const [items, setItems] = useState(null);
  const [form, setForm] = useState(EMPTY);
  const [editingId, setEditingId] = useState(null);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);

  function load() {
    api('GET', '/api/occasions')
      .then((res) => setItems(res.data))
      .catch((err) => toast.error(err));
  }

  useEffect(() => {
    api('GET', '/api/pages/occasions')
      .then(setChoices)
      .catch(() => {});
    load();
  }, []);

  const set = (name) => (e) => {
    setForm({ ...form, [name]: e.target.value });
    setErrors(withoutError(errors, name));
  };

  function reset() {
    setForm(EMPTY);
    setEditingId(null);
    setErrors({});
  }

  function edit(o) {
    setForm({
      person_name: o.person_name,
      relation: o.relation || '',
      type: o.type,
      day: o.day,
      month: o.month,
      remind_days: o.remind_days,
      note: o.note || '',
    });
    setEditingId(o.id);
    setErrors({});
    formRef.current.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  async function remove(o) {
    if (!confirm(t('Delete this date?'))) return;
    try {
      await api('DELETE', '/api/occasions/' + o.id);
      toast(t('Deleted.'));
      if (editingId === o.id) reset();
      load();
    } catch (err) {
      toast.error(err);
    }
  }

  async function save(e) {
    e.preventDefault();
    setSaving(true);
    try {
      const res = editingId
        ? await api('PUT', '/api/occasions/' + editingId, form)
        : await api('POST', '/api/occasions', form);
      toast(res.message);
      reset();
      load();
    } catch (err) {
      setErrors(err.errors || {});
      toast.error(err);
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="container">
      <title>{t('My occasions') + ' · ' + t('Salla')}</title>
      <div className="account-head">
        <div>
          <span className="eyebrow">{t('My occasions')}</span>
          <h1 className="title">
            {t('Never miss')} <span className="it">{t('a day that matters')}</span>
          </h1>
        </div>
      </div>

      <div className="occ-layout">
        <section>
          <div className="occ-intro">
            <i className="bi bi-bell"></i>
            <div>
              <strong>{t('We remind you by email')}</strong>
              <p>
                {t(
                  "Save your family and friends' dates. A few days before, we email you with gift ideas, so there is time to deliver.",
                )}
              </p>
            </div>
          </div>

          <div className="occ-list">
            {!items && (
              <>
                <Skeleton height={90} />
                <Skeleton height={90} />
              </>
            )}

            {items && !items.length && (
              <div className="empty">
                <i className="bi bi-calendar-heart"></i>
                <h3>{t('No dates yet')}</h3>
                <p>{t('Add the first one: a birthday, an anniversary, a graduation…')}</p>
              </div>
            )}

            {items?.map((o) => {
              const date = new Date(o.next_date + 'T00:00:00');
              return (
                <article className="occ" key={o.id}>
                  <div className="occ-date">
                    <b>{date.getDate()}</b>
                    <span>{monthFormat.format(date)}</span>
                  </div>
                  <div>
                    <h3>
                      {o.person_name}
                      {o.relation && <span className="muted occ-relation"> · {o.relation_label || o.relation}</span>}
                    </h3>
                    <p>
                      {o.type_label} · {o.next_label}
                      {o.note && ' · ' + o.note}
                    </p>
                    <span className={'soon' + (o.days_left <= o.remind_days ? ' hot' : '')}>
                      {soonText(o.days_left)}
                    </span>
                  </div>
                  <div className="occ-actions">
                    {o.days_left <= 14 && (
                      <Link className="btn btn-sm" to="/ready-made">
                        {t('Find a gift')}
                      </Link>
                    )}
                    <button type="button" className="icon-btn" onClick={() => edit(o)} aria-label={t('Edit')}>
                      <i className="bi bi-pencil"></i>
                    </button>
                    <button type="button" className="icon-btn" onClick={() => remove(o)} aria-label={t('Delete')}>
                      <i className="bi bi-trash3"></i>
                    </button>
                  </div>
                </article>
              );
            })}
          </div>
        </section>

        <form className="occ-form" ref={formRef} onSubmit={save} noValidate>
          <h2>{editingId ? t('Edit date') : t('Add a date')}</h2>

          <Field name="person_name" label={t('Who?')} errors={errors}>
            <input
              className={inputClass('input', errors, 'person_name')}
              id="person_name"
              value={form.person_name}
              onChange={set('person_name')}
              maxLength={80}
              placeholder={t('e.g. Mum')}
              required
            />
          </Field>

          <div className="row2">
            <Field name="type" label={t('Occasion')} errors={errors}>
              <select
                className={inputClass('select', errors, 'type')}
                id="type"
                value={form.type}
                onChange={set('type')}
              >
                {choices?.types.map((c) => (
                  <option key={c.value} value={c.value}>
                    {c.name}
                  </option>
                ))}
              </select>
            </Field>
            <Field name="relation" label={t('Relation (optional)')} errors={errors}>
              <input
                className={inputClass('input', errors, 'relation')}
                id="relation"
                value={form.relation}
                onChange={set('relation')}
                maxLength={40}
                placeholder={t('e.g. sister')}
              />
            </Field>
          </div>

          <div className="row2">
            <Field name="day" label={t('Day')} errors={errors}>
              <select className={inputClass('select', errors, 'day')} id="day" value={form.day} onChange={set('day')}>
                {DAYS.map((d) => (
                  <option key={d} value={d}>
                    {d}
                  </option>
                ))}
              </select>
            </Field>
            <Field name="month" label={t('Month')} errors={errors}>
              <select
                className={inputClass('select', errors, 'month')}
                id="month"
                value={form.month}
                onChange={set('month')}
              >
                {choices?.months.map((m) => (
                  <option key={m.value} value={m.value}>
                    {m.name}
                  </option>
                ))}
              </select>
            </Field>
          </div>

          <Field name="remind_days" label={t('Remind me')} errors={errors}>
            <select
              className={inputClass('select', errors, 'remind_days')}
              id="remind_days"
              value={form.remind_days}
              onChange={set('remind_days')}
            >
              {choices?.remind.map((r) => (
                <option key={r.value} value={r.value}>
                  {r.name}
                </option>
              ))}
            </select>
          </Field>

          <Field name="note" label={t('Note (optional)')} errors={errors}>
            <input
              className={inputClass('input', errors, 'note')}
              id="note"
              value={form.note}
              onChange={set('note')}
              maxLength={200}
              placeholder={t('Loves white flowers and coffee')}
            />
          </Field>

          <button className="btn btn-accent btn-block" type="submit" disabled={saving}>
            <i className="bi bi-check2"></i> <span>{editingId ? t('Save changes') : t('Save date')}</span>
          </button>
          {editingId && (
            <button className="btn btn-ghost btn-block cancel-edit" type="button" onClick={reset}>
              {t('Cancel')}
            </button>
          )}
        </form>
      </div>
    </div>
  );
}
