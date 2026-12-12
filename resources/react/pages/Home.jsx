import { useEffect, useState } from 'react';
import Cover from './home/Cover.jsx';
import Atelier from './home/Atelier.jsx';
import ReadyShelf from './home/ReadyShelf.jsx';
import BuildYourOwn from './home/BuildYourOwn.jsx';
import { api, t } from '../lib/api.js';
import usePageStyle from '../lib/usePageStyle.js';
import useBodyClass from '../lib/useBodyClass.js';
import useReveal from '../lib/useReveal.js';

// The home page: the owner's film with two buttons, the ready-made shelf, "build your own" (the basket that lights
// what each category puts in it) and, last, the atelier (the card that writes itself).
export default function Home() {
  usePageStyle('home');
  useBodyClass('home-page');
  const [data, setData] = useState(null); // GET /api/home: { ready_made, categories }

  useEffect(() => {
    api('GET', '/api/home')
      .then(setData)
      .catch(() => setData({ ready_made: [], categories: [] }));
  }, []);

  useReveal(data);

  return (
    <>
      <title>{t('Gift baskets you build yourself') + ' · ' + t('Salla')}</title>
      <Cover />
      <ReadyShelf sets={data?.ready_made ?? []} />
      <BuildYourOwn categories={data?.categories ?? []} />
      <Atelier />
    </>
  );
}
