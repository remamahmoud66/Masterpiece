import { describe, expect, it } from 'vitest';
import { renderCard } from '../../resources/react/cards/renderCard.js';

// The card is SVG put into the page as HTML: what the customer typed must stay text, never become markup.
describe('renderCard', () => {
  const design = { paper: '#FFFDF8', ink: '#2B1D16', accent: '#B8532F', motif: 'flowers', headline: 'Happy birthday' };

  it('keeps the message and the sender as text', () => {
    const svg = renderCard(design, '<img src=x onerror=alert(1)>', '<script>alert(2)</script>');
    const box = document.createElement('div');
    box.innerHTML = svg;

    expect(box.querySelector('img')).toBeNull();
    expect(box.querySelector('script')).toBeNull();
    expect(box.textContent).toContain('<img src=x onerror=alert(1)>');
    expect(box.textContent).toContain('<script>alert(2)</script>');
  });

  it('never writes a colour that is not a real #hex', () => {
    const svg = renderCard({ ...design, paper: 'red" onload="alert(1)', accent: 'url(javascript:alert(1))' }, 'Hi', '');
    expect(svg).not.toContain('onload');
    expect(svg).not.toContain('javascript:');
  });

  it('gives each card its own ids, so two cards on one page do not share a glow', () => {
    const one = renderCard(design, 'Hi', '');
    const two = renderCard(design, 'Hi', '');
    const ids = (svg) => [...svg.matchAll(/ id="([^"]+)"/g)].map((m) => m[1]);
    expect(ids(one).some((id) => ids(two).includes(id))).toBe(false);
  });
});
