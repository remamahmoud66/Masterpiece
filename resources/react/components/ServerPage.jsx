import { useEffect } from 'react';
import { useLocation } from 'react-router';
import { t } from '../lib/api.js';

// Every page of the site is drawn by React. A few addresses are not pages but server work:
// paying (/payment/...), "Continue with Google", the language switch, the CSV export, robots.txt.
// A link to one of them (or to an address that does not exist) goes to the server, as a normal page load;
// Laravel then answers: a redirect, a file, or its own 404 page (resources/views/errors).
export default function ServerPage() {
  const location = useLocation();
  // the very first page of the visit came from the server already: loading it again would loop forever
  const firstPage = (window.history.state?.idx ?? 0) === 0;

  useEffect(() => {
    if (!firstPage) window.location.assign(location.pathname + location.search + location.hash);
  }, [location, firstPage]);

  if (!firstPage) return null;
  return (
    <section className="section">
      <div className="container">
        <h1 className="title">{t('Page not found')}</h1>
      </div>
    </section>
  );
}
