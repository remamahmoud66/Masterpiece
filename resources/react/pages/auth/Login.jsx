import { useState } from 'react';
import { Link, useOutletContext, useSearchParams } from 'react-router';
import { AuthField, GoogleButton, PasswordInput, invalid, useAuthForm } from './parts.jsx';
import { t } from '../../lib/api.js';

/** Log in. ?back=/checkout (sent by a React page that needed a login) brings the customer back there afterwards. */
export default function Login() {
  const { google } = useOutletContext();
  const [params] = useSearchParams();
  // just signed up: the e-mail they chose is already filled in, only the password is left
  const [newEmail] = useState(() => {
    const email = sessionStorage.getItem('salla:new-email') || '';
    sessionStorage.removeItem('salla:new-email');
    return email;
  });
  const { form, set, errors, sending, submit } = useAuthForm('/login', {
    email: newEmail,
    password: '',
    remember: false,
  });

  return (
    <>
      <title>{t('Log in') + ' · ' + t('Salla')}</title>
      <h1>
        {t('Welcome')} <span className="it">{t('back')}</span>
      </h1>
      <p className="sub">{t('Log in to finish your gift and follow your orders.')}</p>

      <form className="auth-form" onSubmit={(e) => submit(e, { back: params.get('back') || '' })} noValidate>
        <AuthField name="email" label={t('Email')} errors={errors}>
          <input
            {...invalid(errors, 'email')}
            id="email"
            type="email"
            value={form.email}
            onChange={set('email')}
            required
            autoFocus={!newEmail}
            autoComplete="email"
            dir="ltr"
          />
        </AuthField>
        <AuthField name="password" label={t('Password')} errors={errors}>
          <PasswordInput
            id="password"
            value={form.password}
            onChange={set('password')}
            errors={errors}
            autoComplete="current-password"
            autoFocus={!!newEmail}
          />
        </AuthField>
        <div className="row-between">
          <label className="checkbox">
            <input type="checkbox" checked={form.remember} onChange={set('remember')} /> {t('Remember me')}
          </label>
          <Link className="link" to="/forgot-password">
            {t('Forgot password?')}
          </Link>
        </div>
        <button className="btn btn-accent btn-block" type="submit" disabled={sending}>
          {t('Log in')}
        </button>
        {google && <GoogleButton />}
      </form>

      <p className="switch">
        {t('New to Salla?')}{' '}
        <Link
          className="link"
          to={'/register' + (params.get('back') ? '?back=' + encodeURIComponent(params.get('back')) : '')}
        >
          {t('Create an account')}
        </Link>
      </p>
    </>
  );
}
