import { Navigate, useOutletContext } from 'react-router';
import { AuthField, PasswordInput, invalid, useAuthForm } from './parts.jsx';
import { t } from '../../lib/api.js';

/** Forgot password, step 3 of 3: a new password (only after the code was checked). Then the customer is signed in. */
export default function ForgotReset() {
  const { reset_verified: verified } = useOutletContext();
  const { form, set, errors, sending, submit } = useAuthForm('/forgot-password/new', {
    password: '',
    password_confirmation: '',
  });

  if (!verified) return <Navigate to="/forgot-password" replace />;

  return (
    <>
      <title>{t('New password') + ' · ' + t('Salla')}</title>
      <h1>
        {t('Choose a new')} <span className="it">{t('password')}</span>
      </h1>
      <p className="sub">{t('Code verified. Pick something you will remember.')}</p>

      <form className="auth-form" onSubmit={submit} noValidate>
        <AuthField name="password" label={t('New password')} errors={errors}>
          <PasswordInput
            id="password"
            value={form.password}
            onChange={set('password')}
            errors={errors}
            autoComplete="new-password"
            autoFocus
          />
        </AuthField>
        <AuthField name="password_confirmation" label={t('Confirm new password')} errors={errors}>
          <input
            {...invalid(errors, 'password_confirmation')}
            id="password_confirmation"
            type="password"
            value={form.password_confirmation}
            onChange={set('password_confirmation')}
            required
            autoComplete="new-password"
          />
        </AuthField>
        <button className="btn btn-accent btn-block" type="submit" disabled={sending}>
          {t('Save password')}
        </button>
      </form>
    </>
  );
}
