// What Laravel writes into every page before React starts (resources/views/partials/head.blade.php)
import { afterEach } from 'vitest';
import { cleanup } from '@testing-library/react';

window.SALLA = { locale: 'en', auth: false, user: null, loginUrl: '/login', currency: 'JOD', i18n: {} };

afterEach(cleanup);
