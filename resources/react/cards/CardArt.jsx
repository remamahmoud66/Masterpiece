import { useEffect, useRef } from 'react';
import { fitDrawings, renderCard } from './renderCard.js';

/**
 * A greeting card drawn as an animated SVG (the same drawing the recipient sees from the QR code).
 * renderCard() builds the SVG as text: every word inside it goes through esc(), and the colours are checked
 * as real #hex colours (here and on the server), so nothing a customer types can become code on the page.
 * className: 'svg-card' in the writing studio; leave it out elsewhere and the SVG sits straight in its frame
 * (the wrapper takes no space: display: contents).
 */
export default function CardArt({ design, message = '', sender = '', className }) {
  const ref = useRef(null);
  const svg = renderCard(design, message, sender);

  // an AI drawing is measured once it is on the page, then scaled to fill its place on the card
  useEffect(() => {
    fitDrawings(ref.current);
  }, [svg]);

  return (
    <div
      className={className}
      style={className ? undefined : { display: 'contents' }}
      ref={ref}
      dangerouslySetInnerHTML={{ __html: svg }}
    />
  );
}
