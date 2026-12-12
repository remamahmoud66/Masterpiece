import { useEffect, useState } from 'react';
import Field, { inputClass, withoutError } from '../components/Field.jsx';
import Qr from '../cards/Qr.jsx';
import { AdminPage } from './parts.jsx';
import { api, t } from '../lib/api.js';
import { useToast } from '../context/ToastContext.jsx';

/**
 * Two-step sign-in for the signed-in admin.
 * Off -> "Turn on" shows a QR code -> the admin scans it with an authenticator app -> types the first code -> on.
 * From then on, signing in asks for the password AND the code the phone shows.
 * Turning it off asks for the password again. A lost phone: the owner runs `php artisan salla:two-factor-off email`.
 */
export default function Security() {
  const toast = useToast();
  const [enabled, setEnabled] = useState(null); // null = still loading
  const [setup, setSetup] = useState(null); // { secret, qr } while it is being turned on
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [errors, setErrors] = useState({});
  const [sending, setSending] = useState(false);

  useEffect(() => {
    api('GET', '/api/admin/two-factor')
      .then((res) => setEnabled(res.enabled))
      .catch((err) => toast.error(err));
  }, []);

  // one place for the three requests: errors under the field, the answer's message as a toast
  async function send(method, url, body, done) {
    setSending(true);
    setErrors({});
    try {
      const res = await api(method, url, body);
      if (res.message) toast(res.message);
      done(res);
    } catch (err) {
      setErrors(err.errors || {});
      if (!err.errors) toast.error(err);
    }
    setSending(false);
  }

  function start() {
    send('POST', '/api/admin/two-factor', {}, (res) => {
      setSetup(res);
      setCode('');
    });
  }

  function confirmCode(e) {
    e.preventDefault();
    send('POST', '/api/admin/two-factor/confirm', { code }, () => {
      setEnabled(true);
      setSetup(null);
      setCode('');
    });
  }

  function turnOff(e) {
    e.preventDefault();
    send('DELETE', '/api/admin/two-factor', { password }, () => {
      setEnabled(false);
      setPassword('');
    });
  }

  return (
    <AdminPage title={t('Two-step sign-in')}>
      <div className="a-card narrow-card">
        <h2>
          <i className={'bi ' + (enabled ? 'bi-shield-check' : 'bi-shield-lock')}></i>{' '}
          {enabled === null ? '…' : enabled ? t('Two-step sign-in is on') : t('Two-step sign-in is off')}
        </h2>
        <p className="muted security-lead">
          {t(
            'With two-step sign-in, a stolen password is not enough: signing in also asks for the 6-digit code your phone shows.',
          )}
        </p>

        {/* off, not started: one button */}
        {enabled === false && !setup && (
          <button type="button" className="btn btn-accent section-top" onClick={start} disabled={sending}>
            <i className="bi bi-shield-plus"></i>
            {t('Turn on')}
          </button>
        )}

        {/* being turned on: scan, then type the first code */}
        {enabled === false && setup && (
          <form className="form-grid-a section-top" onSubmit={confirmCode} noValidate>
            <div className="full">
              <p>
                {t('1. Scan this code with an authenticator app (Google Authenticator, Microsoft Authenticator…).')}
              </p>
              <Qr text={setup.qr} className="two-factor-qr" />
              <p className="muted">
                {t('No camera? Type this key in the app:')} <code dir="ltr">{setup.secret}</code>
              </p>
            </div>
            <Field
              name="code"
              label={t('2. Type the 6-digit code the app shows')}
              errors={errors}
              className="field full"
            >
              <input
                id="code"
                className={inputClass('input', errors, 'code')}
                inputMode="numeric"
                autoComplete="one-time-code"
                maxLength={6}
                dir="ltr"
                value={code}
                onChange={(e) => {
                  setCode(e.target.value.replace(/\D/g, ''));
                  setErrors((old) => withoutError(old, 'code'));
                }}
                autoFocus
              />
            </Field>
            <div className="full form-buttons start">
              <button type="button" className="btn btn-ghost" onClick={() => setSetup(null)}>
                {t('Cancel')}
              </button>
              <button className="btn btn-accent" disabled={sending || code.length !== 6}>
                {t('Turn on')}
              </button>
            </div>
          </form>
        )}

        {/* on: turning it off needs the password */}
        {enabled && (
          <form className="form-grid-a section-top" onSubmit={turnOff} noValidate>
            <Field name="password" label={t('Your password, to turn it off')} errors={errors} className="field full">
              <input
                id="password"
                type="password"
                className={inputClass('input', errors, 'password')}
                autoComplete="current-password"
                value={password}
                onChange={(e) => {
                  setPassword(e.target.value);
                  setErrors((old) => withoutError(old, 'password'));
                }}
              />
            </Field>
            <div className="full">
              <button className="btn btn-ghost" disabled={sending || !password}>
                <i className="bi bi-shield-x"></i>
                {t('Turn off')}
              </button>
            </div>
          </form>
        )}
      </div>
    </AdminPage>
  );
}
