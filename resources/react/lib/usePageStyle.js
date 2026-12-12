import { useEffect } from 'react';

// A page's own stylesheet, added while the page is open: a name ('home' = public/css/home.css) or a full address.
// It goes before the house styles (maison.css), so a page can change the house look.
// Two pages in a row can share one file (My Basket → one order both use account.css), so the link counts
// how many pages are using it and is only taken away when the last one has left.
export default function usePageStyle(name) {
  useEffect(() => {
    const id = 'page-css-' + name.replace(/\W/g, '-');
    let link = document.getElementById(id);
    if (!link) {
      link = document.createElement('link');
      link.id = id;
      link.rel = 'stylesheet';
      link.href = name.includes('/') ? name : '/css/' + name + '.css?v=' + (window.SALLA.css?.[name] ?? '');
      link.dataset.users = '0';
    }
    // (again) just before the house styles, in the order the page asks: a file kept from the last page moves into place.
    // The first page's file is already in the HTML in its place (spa.blade.php, data-first): it is NOT moved, because
    // moving a <link> makes the browser drop and re-apply it, and the page would jump for a moment (QA: layout shift).
    if (link.dataset.first) delete link.dataset.first;
    else document.getElementById('page-styles').before(link);
    link.dataset.users = String(Number(link.dataset.users) + 1);

    // let go a moment after leaving, so the old page never flashes unstyled under the veil
    return () =>
      setTimeout(() => {
        link.dataset.users = String(Number(link.dataset.users) - 1);
        if (link.dataset.users === '0') link.remove();
      }, 450);
  }, [name]);
}
