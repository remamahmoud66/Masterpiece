import { describe, expect, it } from 'vitest';
import { clock, initials, isoDay, nextDays } from '../../resources/react/lib/format.js';
import { jod, t, tc } from '../../resources/react/lib/api.js';

describe('money (same as PHP jod())', () => {
  it('writes dinars like the e-mails do', () => {
    expect(jod(21)).toBe('21');
    expect(jod(2.5)).toBe('2.50');
    expect(jod('2.25')).toBe('2.25');
    expect(jod(1.125)).toBe('1.125');
    expect(jod(null)).toBe('0');
    expect(jod(0.1 + 0.2)).toBe('0.30');   // no 0.30000000000000004
  });
});

describe('dates and names', () => {
  it('writes a day as the server expects it', () => {
    expect(isoDay(new Date(2026, 0, 5))).toBe('2026-01-05');
  });

  it('counts the next days across a month end', () => {
    expect(nextDays('2026-12-30', 3).map(isoDay)).toEqual(['2026-12-30', '2026-12-31', '2027-01-01']);
  });

  it('writes voice message lengths', () => {
    expect(clock(67)).toBe('1:07');
    expect(clock(-3)).toBe('0:00');
    expect(clock(undefined)).toBe('0:00');
  });

  it('makes initials like User::initials()', () => {
    expect(initials('Sara Haddad')).toBe('SH');
    expect(initials('  huda  ')).toBe('H');
    expect(initials('')).toBe('?');
  });
});

describe('translation', () => {
  it('fills the :words in', () => {
    expect(t(':min–:max pieces', { min: 4, max: 9 })).toBe('4–9 pieces');
  });

  it('uses the Arabic word when Laravel sent one', () => {
    window.SALLA.i18n = { Basket: 'سلة' };
    expect(t('Basket')).toBe('سلة');
    expect(t('Not translated')).toBe('Not translated');
    window.SALLA.i18n = {};
  });

  it('chooses the right plural, like trans_choice()', () => {
    expect(tc(':count piece|:count pieces', 1)).toBe('1 piece');
    expect(tc(':count piece|:count pieces', 3)).toBe('3 pieces');
    window.SALLA.i18n = { ':count piece|:count pieces': '{1} قطعة واحدة|[2,10] :count قطع|[11,*] :count قطعة' };
    expect(tc(':count piece|:count pieces', 1)).toBe('قطعة واحدة');
    expect(tc(':count piece|:count pieces', 3)).toBe('3 قطع');
    expect(tc(':count piece|:count pieces', 12)).toBe('12 قطعة');
    window.SALLA.i18n = {};
  });
});
