import { useState } from 'react';
import { Link, Navigate, useOutletContext } from 'react-router';
import { CodeBoxes, useAuthForm } from './parts.jsx';
import { t } from '../../lib/api.js';

/**
 * Forgot password, step 2 of 3: the 6-digit code from the e-mail, one digit per box (CodeBoxes in parts.jsx).
 */
export default function ForgotCode() {
  const { reset_email: email } = useOutletContext();
  const { errors, sending, submit } = useAuthForm('/forgot-password/code', { code: '' });
  const [digits, setDigits] = useState(['', '', '', '', '', '']);

  if (!email) return <Navigate to="/forgot-password" replace />; // no code was asked for in this visit

  return (
    <>
      <title>{t('Enter the code') + ' · ' + t('Salla')}</title>
      <h1>
        {t('Check your')} <span className="it">{t('email')}</span>
      </h1>
      <p className="sub">{t('We sent a 6-digit code to :email. It is valid for 15 minutes.', { email })}</p>

      <form className="auth-form" onSubmit={(e) => submit(e, { code: digits.join('') })} noValidate>
        <CodeBoxes digits={digits} setDigits={setDigits} invalid={!!errors.code} />
        {errors.code && (
          <p className="error" role="alert">
            {errors.code[0]}
          </p>
        )}
        <button className="btn btn-accent btn-block" type="submit" disabled={sending}>
          {t('Verify code')}
        </button>
      </form>
      <p className="switch">
        {t('Did not get it?')}{' '}
        <Link className="link" to="/forgot-password">
          {t('Send a new code')}
        </Link>
      </p>
    </>
  );
}
