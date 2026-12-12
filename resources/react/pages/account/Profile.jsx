import { useEffect, useState } from 'react';
import Field, { inputClass, withoutError } from '../../components/Field.jsx';
import { api, t } from '../../lib/api.js';
import usePageStyle from '../../lib/usePageStyle.js';
import { useToast } from '../../context/ToastContext.jsx';
import Skeleton from '../../components/Skeleton.jsx';

const NO_PASSWORD = { current_password: '', password: '', password_confirmation: '' };

/**
 * My profile: photo, personal details and password.
 * Details: GET/PATCH /api/profile · photo: POST /api/profile/avatar · password: PATCH /api/profile/password
 */
export default function Profile() {
  usePageStyle('account');
  const toast = useToast();
  const [user, setUser] = useState(null); // what is saved (the card on the left)
  const [extra, setExtra] = useState(null); // cities, favorites count, member year
  const [form, setForm] = useState(null); // what is being typed
  const [errors, setErrors] = useState({});
  const [password, setPassword] = useState(NO_PASSWORD);
  const [passwordErrors, setPasswordErrors] = useState({});

  useEffect(() => {
    api('GET', '/api/profile')
      .then((res) => {
        setUser(res.data);
        setForm({
          name: res.data.name,
          email: res.data.email,
          phone: res.data.phone || '',
          city: res.data.city || '',
          address: res.data.address || '',
        });
      })
      .catch((err) => toast.error(err));
    api('GET', '/api/pages/profile')
      .then(setExtra)
      .catch(() => {});
  }, []);

  if (!user || !form)
    return (
      <div className="container">
        <Skeleton height={420} className="profile-wait" />
      </div>
    );

  const set = (name) => (e) => {
    setForm({ ...form, [name]: e.target.value });
    setErrors(withoutError(errors, name));
  };
  const setPw = (name) => (e) => {
    setPassword({ ...password, [name]: e.target.value });
    setPasswordErrors(withoutError(passwordErrors, name));
  };

  async function saveDetails(e) {
    e.preventDefault();
    try {
      const res = await api('PATCH', '/api/profile', form);
      setUser(res.data);
      setErrors({});
      toast(res.message);
    } catch (err) {
      setErrors(err.errors || {});
      toast.error(err);
    }
  }

  async function savePassword(e) {
    e.preventDefault();
    try {
      const res = await api('PATCH', '/api/profile/password', password);
      setPassword(NO_PASSWORD);
      setPasswordErrors({});
      toast(res.message);
    } catch (err) {
      setPasswordErrors(err.errors || {});
      toast.error(err);
    }
  }

  // a new photo: sent as a file (FormData), the server answers with its address
  async function changePhoto(e) {
    const file = e.target.files[0];
    if (!file) return;
    const data = new FormData();
    data.append('avatar', file);
    try {
      const res = await api('POST', '/api/profile/avatar', data);
      setUser({ ...user, avatar: res.data.avatar });
      toast(res.message);
    } catch (err) {
      toast.error(err);
    }
    e.target.value = ''; // the same file can be chosen again
  }

  return (
    <div className="container">
      <title>{t('My Profile') + ' · ' + t('Salla')}</title>
      <div className="account-head">
        <div>
          <span className="eyebrow">{t('My Profile')}</span>
          <h1 className="title">
            {t('Hello,')} <span className="it">{user.name.split(' ')[0]}</span>
          </h1>
        </div>
      </div>

      <div className="profile">
        <aside className="panel profile-card">
          <div className="avatar-xl">
            {user.avatar ? <img src={user.avatar} alt="" /> : user.initials}
            <label htmlFor="avatar-input">
              <i className="bi bi-camera"></i>&nbsp;{t('Change')}
            </label>
          </div>
          <input type="file" id="avatar-input" accept="image/png,image/jpeg,image/webp" hidden onChange={changePhoto} />
          <h3>{user.name}</h3>
          <p className="muted profile-email">{user.email}</p>
          {user.google && (
            <span className="badge google-badge">
              <i className="bi bi-google"></i> {t('Google account')}
            </span>
          )}
          <div className="stat-row">
            <div>
              <b>{user.orders_count}</b>
              <span>{t('Orders')}</span>
            </div>
            <div>
              <b>{extra?.favorites_count ?? '·'}</b>
              <span>{t('Favorites')}</span>
            </div>
            <div>
              <b>{extra?.member_year ?? '·'}</b>
              <span>{t('Member since')}</span>
            </div>
          </div>
        </aside>

        <div>
          <form className="panel" onSubmit={saveDetails} noValidate>
            <h3 className="form-heading">{t('Personal details')}</h3>
            <div className="grid-2">
              <Field name="name" label={t('Full name')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'name')}
                  id="name"
                  value={form.name}
                  onChange={set('name')}
                  required
                  autoComplete="name"
                />
              </Field>
              <Field name="email" label={t('Email')} errors={errors}>
                {/* a Google account keeps its Google e-mail */}
                <input
                  className={inputClass('input', errors, 'email')}
                  id="email"
                  type="email"
                  value={form.email}
                  onChange={set('email')}
                  readOnly={user.google}
                  dir="ltr"
                  autoComplete="email"
                />
              </Field>
              <Field name="phone" label={t('Phone number')} errors={errors}>
                <input
                  className={inputClass('input', errors, 'phone')}
                  id="phone"
                  value={form.phone}
                  onChange={set('phone')}
                  placeholder="07XXXXXXXX"
                  dir="ltr"
                  inputMode="tel"
                  autoComplete="tel"
                />
              </Field>
              <Field name="city" label={t('City')} errors={errors}>
                <select
                  className={inputClass('select', errors, 'city')}
                  id="city"
                  value={form.city}
                  onChange={set('city')}
                >
                  <option value="">—</option>
                  {extra?.cities.map((c) => (
                    <option key={c.value} value={c.value}>
                      {c.name}
                    </option>
                  ))}
                </select>
              </Field>
            </div>
            <Field name="address" label={t('Address')} errors={errors} className="field address-field">
              <input
                className={inputClass('input', errors, 'address')}
                id="address"
                value={form.address}
                onChange={set('address')}
                maxLength={255}
              />
            </Field>
            <div className="form-actions">
              <button className="btn btn-accent" type="submit">
                {t('Save changes')}
              </button>
            </div>
          </form>

          <form className="panel panel-gap" onSubmit={savePassword} noValidate>
            <h3 className="form-heading">{t('Password')}</h3>
            <div className="grid-3">
              {/* a Google account never had a password here, so there is no "current" one to ask for */}
              {!user.google && (
                <Field name="current_password" label={t('Current password')} errors={passwordErrors}>
                  <input
                    className={inputClass('input', passwordErrors, 'current_password')}
                    id="current_password"
                    type="password"
                    value={password.current_password}
                    onChange={setPw('current_password')}
                    autoComplete="current-password"
                  />
                </Field>
              )}
              <Field name="password" label={t('New password')} errors={passwordErrors}>
                <input
                  className={inputClass('input', passwordErrors, 'password')}
                  id="password"
                  type="password"
                  value={password.password}
                  onChange={setPw('password')}
                  autoComplete="new-password"
                />
              </Field>
              <Field name="password_confirmation" label={t('Confirm new password')} errors={passwordErrors}>
                <input
                  className={inputClass('input', passwordErrors, 'password_confirmation')}
                  id="password_confirmation"
                  type="password"
                  value={password.password_confirmation}
                  onChange={setPw('password_confirmation')}
                  autoComplete="new-password"
                />
              </Field>
            </div>
            <div className="form-actions">
              <button className="btn" type="submit">
                {t('Change password')}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}
