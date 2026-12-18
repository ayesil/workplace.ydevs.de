import { i18n } from './i18n/i18n';
import { pseudoLocalise, pseudoMessage } from './i18n/pseudo';
import { formatCurrency, formatDate, formatDateTime, formatNumber, formatRelative } from './format';

describe('formatting', () => {
  it('formats in German and English', async () => {
    await i18n.changeLanguage('de');
    expect(formatNumber(12480.5)).toBe('12.480,5');
    expect(formatCurrency(1248050)).toMatch(/^12\.480,50\s€$/);
    expect(formatDate('2027-03-04T10:00:00Z', 'short')).toBe('04.03.27');
    expect(formatDateTime('2027-03-04T10:00:00Z')).toMatch(/04\.03\.2027/);
    const now = new Date('2027-03-04T10:00:00Z');
    expect(formatRelative(new Date('2027-03-04T09:55:00Z'), now)).toBe('vor 5 Minuten');
    expect(formatRelative(new Date('2027-03-04T09:59:50Z'), now)).toBe('jetzt');
    await i18n.changeLanguage('en');
    expect(formatRelative(new Date('2027-03-06T10:00:00Z'), now)).toBe('in 2 days');
    expect(formatNumber(1234.5)).toBe('1,234.5');
    await i18n.changeLanguage('de');
  });

  it('pseudo-localises text but not ICU arguments', () => {
    expect(pseudoMessage('Hallo {name}')).toBe('[Hállö {name}~~]');
    expect(pseudoLocalise({ a: { b: 'Start' }, n: 3 })).toEqual({ a: { b: '[Stárt~~]' }, n: '3' });
  });
});
