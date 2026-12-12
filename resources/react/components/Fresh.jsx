import { useLocation } from 'react-router';

/**
 * A page that shows one thing from its address (/products/:slug, /card/:token …) starts again from zero
 * when the address changes: React reuses a component when only the :slug changes, and would keep the
 * old page's state ("not found", the photo shown, the box already open). A new key = a brand new page.
 */
export default function Fresh({ page: Page }) {
  const { pathname } = useLocation();
  return <Page key={pathname} />;
}
