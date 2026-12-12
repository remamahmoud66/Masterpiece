import { Link } from 'react-router';
import { AuthField, invalid, useAuthForm } from './parts.jsx';
import { t } from '../../lib/api.js';

/** Forgot password, step 1 of 3: the e-mail. The server sends a 6-digit code (it answers the same whether the account exists or not). */
export default function ForgotEmail() {
  const { form, set, errors, sending, submit } = useAuthForm('/forgot-password', { email: '' });

  return (
    <>
      <title>{t('Forgot password') + ' · ' + t('Salla')}</title>
      <h1>
        {t('Forgot your')} <span className="it">{t('password?')}</span>
      </h1>
      <p className="sub">{t('Enter your email and we will send you a 6-digit code.')}</p>

      <form className="auth-form" onSubmit={submit} noValidate>
        <AuthField name="email" label={t('Email')} errors={errors}>
          <input
            {...invalid(errors, 'email')}
            id="email"
            type="email"
            value={form.email}
            onChange={set('email')}
            required
            autoFocus
            dir="ltr"
            autoComplete="email"
          />
        </AuthField>
        <button className="btn btn-accent btn-block" type="submit" disabled={sending}>
          {t('Send code')}
        </button>
      </form>
      <p className="switch">
        <Link className="link" to="/login">
          {t('Back to log in')}
        </Link>
      </p>
    </>
  );
}
