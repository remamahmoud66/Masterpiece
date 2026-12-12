import { useState } from 'react';
import { Link } from 'react-router';
import { CodeBoxes, useAuthForm } from './parts.jsx';
import { t } from '../../lib/api.js';

/**
 * Two-step sign-in, step 2: the password was right, now the 6 digits the authenticator app shows.
 * Laravel keeps the half-signed-in account for 5 minutes; a right code signs in and opens the next page.
 */
export default function TwoFactor() {
  const { errors, sending, submit } = useAuthForm('/login/two-factor', { code: '' });
  const [digits, setDigits] = useState(['', '', '', '', '', '']);

  return (
    <>
      <title>{t('Two-step sign-in') + ' · ' + t('Salla')}</title>
      <h1>
        {t('One more')} <span className="it">{t('step')}</span>
      </h1>
      <p className="sub">{t('Open your authenticator app and type the 6-digit code it shows for Salla.')}</p>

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
        <Link className="link" to="/login">
          {t('Back to log in')}
        </Link>
      </p>
    </>
  );
}
