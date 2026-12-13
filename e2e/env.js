// The browser tests run against their own server and database: no real e-mail, payment, AI or Google sign-in.
export const PORT = 8040;
export const BASE_URL = `http://127.0.0.1:${PORT}`;

export const env = {
  ...process.env,
  APP_ENV: 'local',
  APP_DEBUG: 'false',
  APP_URL: BASE_URL,
  PUBLIC_URL: BASE_URL,
  SANCTUM_STATEFUL_DOMAINS: `127.0.0.1:${PORT}`,
  SESSION_DOMAIN: '',
  SESSION_SECURE_COOKIE: 'false',
  DB_CONNECTION: 'mysql',
  DB_DATABASE: 'salla_e2e',
  MAIL_MAILER: 'array',
  QUEUE_CONNECTION: 'sync',
  CACHE_STORE: 'file',
  GEMINI_API_KEY: '',
  STRIPE_KEY: '',
  STRIPE_SECRET: '',
  STRIPE_WEBHOOK_SECRET: '',
  GOOGLE_CLIENT_ID: '',
  GOOGLE_CLIENT_SECRET: '',
  SALLA_DEMO_DATA: 'true',
};
