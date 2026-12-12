import { Link, useOutletContext, useSearchParams } from 'react-router';
import { AuthField, GoogleButton, PasswordInput, invalid, useAuthForm } from './parts.jsx';
import { t } from '../../lib/api.js';

/** Create an account: every new account is a customer (the role is never taken from the form, on the server). */
export default function Register() {
  const { google } = useOutletContext();
  const [params] = useSearchParams();
  const { form, set, errors, sending, submit } = useAuthForm('/register', {
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
  });

  return (
    <>
      <title>{t('Create an account') + ' · ' + t('Salla')}</title>
      <h1>
        {t('Create your')} <span className="it">{t('account')}</span>
      </h1>
      <p className="sub">{t('Browse freely — you only need an account to send a gift.')}</p>

      {/* after signing up the login page opens with this e-mail filled in (kept in this tab only, never in the address) */}
      <form
        className="auth-form"
        onSubmit={(e) =>
          submit(e, { back: params.get('back') || '' }, () => sessionStorage.setItem('salla:new-email', form.email))
        }
        noValidate
      >
        <AuthField name="name" label={t('Full name')} errors={errors}>
          <input
            {...invalid(errors, 'name')}
            id="name"
            value={form.name}
            onChange={set('name')}
            required
            autoFocus
            autoComplete="name"
          />
        </AuthField>
        <div className="grid-2">
          <AuthField name="email" label={t('Email')} errors={errors}>
            <input
              {...invalid(errors, 'email')}
              id="email"
              type="email"
              value={form.email}
              onChange={set('email')}
              required
              autoComplete="email"
              dir="ltr"
            />
          </AuthField>
          <AuthField name="phone" label={t('Phone number')} errors={errors}>
            <input
              {...invalid(errors, 'phone')}
              id="phone"
              value={form.phone}
              onChange={set('phone')}
              required
              placeholder="07XXXXXXXX"
              dir="ltr"
              inputMode="tel"
              autoComplete="tel"
            />
          </AuthField>
        </div>
        <AuthField
          name="password"
          label={t('Password')}
          errors={errors}
          hint={t('At least 8 characters, with letters and numbers.')}
        >
          <PasswordInput
            id="password"
            value={form.password}
            onChange={set('password')}
            errors={errors}
            autoComplete="new-password"
          />
        </AuthField>
        <AuthField name="password_confirmation" label={t('Confirm password')} errors={errors}>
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
          {t('Create account')}
        </button>
        {google && <GoogleButton />}
      </form>

      <p className="switch">
        {t('Already have an account?')}{' '}
        <Link className="link" to="/login">
          {t('Log in')}
        </Link>
      </p>
    </>
  );
}
