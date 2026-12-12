import { useEffect, useState } from 'react';
import loadScript from '../lib/loadScript.js';
import { qrSvg } from './renderCard.js';

// A QR code for a link, drawn as SVG (the library loads the first time one is needed).
export default function Qr({ text, className }) {
  const [ready, setReady] = useState(!!window.qrcode);

  useEffect(() => {
    if (!ready)
      loadScript('/vendor/qrcode/qrcode.min.js')
        .then(() => setReady(true))
        .catch(() => {});
  }, [ready]);

  return <span className={className} dangerouslySetInnerHTML={{ __html: ready ? qrSvg(text) : '' }} />;
}
