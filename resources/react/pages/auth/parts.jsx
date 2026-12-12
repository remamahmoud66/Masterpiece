import { useEffect, useRef, useState } from 'react';
import { api, t } from '../../lib/api.js';
import { withoutError } from '../../components/Field.jsx';

/**
 * The form state of an auth page, and sending it.
 * The forms post to the same Laravel routes as before (/login, /register …). Asked for JSON, Laravel answers
 * a mistake with the errors (422), and success with { redirect }: we open that address with a full load,
 * because the signed-in user and the security token have changed.
 */
export function useAuthForm(url, initial) {
  const [form, setForm] = useState(initial);
  const [errors, setErrors] = useState({});
  const [sending, setSending] = useState(false);

  // change one field; its red error goes away
  const set = (name) => (e) => {
    setForm({ ...form, [name]: e.target.type === 'checkbox' ? e.target.checked : e.target.value });
    setErrors((old) => withoutError(old, name));
  };

  async function submit(e, extra = {}, onDone) {
    e?.preventDefault();
    setSending(true);
    setErrors({});
    try {
      const res = await api('POST', url, { ...form, ...extra });
      onDone?.(res);
      window.location.assign(res.redirect); // stays "sending" while the next page loads
    } catch (err) {
      // a refused form shows its errors; anything else (too many tries, no connection) shows under the first field
      setErrors(Object.keys(err.errors || {}).length ? err.errors : { [Object.keys(initial)[0]]: [err.message] });
      setSending(false);
    }
  }

  return { form, setForm, set, errors, sending, submit };
}

// A field with its label and its error; the input is linked to the error for screen readers.
export function AuthField({ name, label, errors, children, hint }) {
  const error = errors[name]?.[0];
  return (
    <div className="field">
      {label && <label htmlFor={name}>{label}</label>}
      {children}
      {error && (
        <p className="error" id={name + '-error'} role="alert">
          {error}
        </p>
      )}
      {hint && <p className="hint hint-flush">{hint}</p>}
    </div>
  );
}

// The attributes an input needs to show it was refused
export function invalid(errors, name) {
  return errors[name]
    ? { className: 'input is-invalid', 'aria-invalid': true, 'aria-describedby': name + '-error' }
    : { className: 'input' };
}

// A password with an eye button to show / hide what was typed
export function PasswordInput({ id, value, onChange, errors, autoComplete, autoFocus }) {
  const [shown, setShown] = useState(false);
  return (
    <div className="pass">
      <input
        {...invalid(errors, id)}
        id={id}
        type={shown ? 'text' : 'password'}
        value={value}
        onChange={onChange}
        required
        autoComplete={autoComplete}
        autoFocus={autoFocus}
      />
      <button type="button" onClick={() => setShown(!shown)} aria-label={t('Show password')} aria-pressed={shown}>
        <i className={'bi ' + (shown ? 'bi-eye-slash' : 'bi-eye')}></i>
      </button>
    </div>
  );
}

// "Continue with Google": a real page change to Google and back (Laravel Socialite handles it)
export function GoogleButton() {
  return (
    <>
      <div className="divider">{t('or')}</div>
      <a href="/auth/google" className="btn btn-block google">
        <svg viewBox="0 0 48 48" aria-hidden="true">
          <path
            fill="#FFC107"
            d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"
          />
          <path
            fill="#FF3D00"
            d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"
          />
          <path
            fill="#4CAF50"
            d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"
          />
          <path
            fill="#1976D2"
            d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"
          />
        </svg>
        {t('Continue with Google')}
      </a>
    </>
  );
}

/**
 * Six boxes for a 6-digit code, one digit per box (the e-mail code, the authenticator app's code).
 * Fast typing, pasting the whole code and the phone's autofill all spread the digits over the boxes.
 * digits: an array of 6 strings, kept by the page (it sends digits.join('')).
 */
export function CodeBoxes({ digits, setDigits, invalid }) {
  const boxes = useRef([]);

  useEffect(() => {
    boxes.current[0]?.focus();
  }, []);

  // write the digits from box "from" onwards, then move the cursor after the last one
  function fill(from, typed) {
    const next = [...digits];
    let box = from;
    typed.forEach((d) => {
      if (box < 6) next[box++] = d;
    });
    setDigits(next);
    boxes.current[Math.min(box, 5)]?.focus();
  }

  function onChange(i, value) {
    const typed = value.match(/\d/g) || [];
    if (typed.length) fill(i, typed);
    else setDigits(digits.map((d, j) => (j === i ? '' : d))); // the digit was deleted
  }

  function onKeyDown(i, e) {
    // a digit typed on a full box replaces it
    if (/^\d$/.test(e.key) && digits[i]) {
      e.preventDefault();
      fill(i, [e.key]);
    }
    // backspace on an empty box goes back and clears the one before
    if (e.key === 'Backspace' && !digits[i] && i > 0) {
      e.preventDefault();
      setDigits(digits.map((d, j) => (j === i - 1 ? '' : d)));
      boxes.current[i - 1].focus();
    }
  }

  return (
    <div className="otp" role="group" aria-label={t('6-digit code')}>
      {digits.map((digit, i) => (
        <input
          key={i}
          ref={(el) => {
            boxes.current[i] = el;
          }}
          inputMode="numeric"
          autoComplete="one-time-code"
          aria-label={String(i + 1)}
          aria-invalid={invalid ? true : undefined}
          value={digit}
          onChange={(e) => onChange(i, e.target.value)}
          onKeyDown={(e) => onKeyDown(i, e)}
          onPaste={(e) => {
            e.preventDefault();
            fill(0, (e.clipboardData.getData('text').match(/\d/g) || []).slice(0, 6));
          }}
        />
      ))}
    </div>
  );
}
