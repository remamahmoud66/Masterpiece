import { jod, t } from '../lib/api.js';

// 12.50 JOD, with the currency small (same format as PHP jod() in the e-mails)
export default function Money({ value }) {
  return (
    <>
      {jod(value)} <small>{t('JOD')}</small>
    </>
  );
}
