// The admin never shows a stored code ("large", "get-well", "unpaid"): codeLabel turns it into a word (QA row 164).
// The site's language is read once at start (window.SALLA, English in setup.js), so these are the English names;
// in Arabic the same codes come from lang/ar.json.
import { describe, expect, it } from 'vitest';
import { codeLabel } from '../../resources/react/admin/parts.jsx';

describe('codeLabel', () => {
  it('capitalises a plain code', () => {
    expect(codeLabel('large')).toBe('Large');
    expect(codeLabel('unpaid')).toBe('Unpaid');
    expect(codeLabel('breakfast')).toBe('Breakfast');
  });

  it('turns dashes and underscores into spaces', () => {
    expect(codeLabel('out_for_delivery')).toBe('Out for delivery');
  });

  it('uses the proper name where the code is short for something', () => {
    expect(codeLabel('idea')).toBe('New idea');
    expect(codeLabel('get-well')).toBe('Get well soon');
    expect(codeLabel('ramadan')).toBe('Ramadan & Eid');
  });

  it('shows nothing for an empty code', () => {
    expect(codeLabel(null)).toBe('');
    expect(codeLabel('')).toBe('');
  });
});
